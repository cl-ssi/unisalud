<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * MINSAL "API Contactabilidad de Personas": the addresses and contact data
 * (phones, email) recorded for a person in several health-system sources.
 *
 *   GET {url}/apiContactabilidad/obtener/direccion?rutPersona=X&dvPersona=Y
 *   GET {url}/apiContactabilidad/obtener/contacto?rutPersona=X&dvPersona=Y
 *
 * Both answer a JSON list. It runs on the same Apigee gateway as API Personas:
 * by default it uses API Personas' token, or its own client credentials when
 * API_CONTACTABILIDAD_KEY / _SECRET are set. The MINSAL app must be subscribed
 * to the API product, else the gateway answers 401 "no apiproduct match found".
 */
class ApiContactabilidadService
{
    private const TOKEN_CACHE_KEY = 'api_contactabilidad.token';

    /** Answers are kept briefly, so opening and submitting the review form costs one call. */
    private const RESULT_CACHE_MINUTES = 10;

    public static function baseUrl(): ?string
    {
        $url = config('services.api_contactabilidad.url');
        if (filled($url)) {
            return rtrim($url, '/');
        }

        // Same gateway as API Personas: its scheme and host.
        $personas = parse_url((string) config('services.api_personas.url'));

        return isset($personas['scheme'], $personas['host'])
            ? $personas['scheme'] . '://' . $personas['host'] . (isset($personas['port']) ? ':' . $personas['port'] : '')
            : null;
    }

    public static function isConfigured(): bool
    {
        return filled(self::baseUrl())
            && (self::hasOwnCredentials() || ApiPersonasService::isConfigured());
    }

    /**
     * Addresses and contacts for a RUN, or ['error' => ...].
     *
     * @return array{addresses: array<int, array>, contacts: array<int, array>}|array{error: string}
     */
    public function lookup(string|int $run, ?string $dv = null): array
    {
        $run = (int) preg_replace('/\D/', '', (string) $run);
        $dv = strtoupper(trim((string) $dv)) ?: FonasaService::dv($run);

        if ($run <= 0 || $dv !== FonasaService::dv($run)) {
            return ['error' => 'Run inválido'];
        }
        if (! self::isConfigured()) {
            return ['error' => 'API Contactabilidad no está configurada (API_PERSONAS_* o API_CONTACTABILIDAD_*)'];
        }

        $cacheKey = "api_contactabilidad.lookup.{$run}";
        if (is_array($cached = Cache::get($cacheKey))) {
            return $cached;
        }

        $addresses = $this->fetch('direccion', $run, $dv);
        if (isset($addresses['error'])) {
            return $addresses;
        }
        $contacts = $this->fetch('contacto', $run, $dv);
        if (isset($contacts['error'])) {
            return $contacts;
        }

        $result = ['addresses' => self::newestFirst($addresses), 'contacts' => self::newestFirst($contacts)];
        Cache::put($cacheKey, $result, now()->addMinutes(self::RESULT_CACHE_MINUTES));

        return $result;
    }

    /** The newest date a record carries: informed at the source, else loaded into the database. */
    public static function recordDate(array $record): ?string
    {
        foreach (['fecha_informada_origen', 'fecha_actualizacion_bd'] as $key) {
            $value = trim((string) ($record[$key] ?? ''));
            if ($value !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
                return substr($value, 0, 10);
            }
        }

        return null;
    }

    private static function newestFirst(array $records): array
    {
        $records = array_values(array_filter($records, 'is_array'));
        usort($records, fn ($a, $b) => strcmp((string) self::recordDate($b), (string) self::recordDate($a)));

        return $records;
    }

    /** @return array<int, array>|array{error: string} */
    private function fetch(string $endpoint, int $run, string $dv): array
    {
        $path = "/apiContactabilidad/obtener/{$endpoint}";
        $query = ['rutPersona' => $run, 'dvPersona' => $dv];

        try {
            $response = $this->get($path, $query);
            if ($response->status() === 401 && self::looksLikeExpiredToken($response->json())) {
                $this->forgetToken();
                $response = $this->get($path, $query);
            }
        } catch (\Throwable $e) {
            Log::warning('API Contactabilidad lookup failed', ['run' => $run, 'endpoint' => $endpoint, 'error' => $e->getMessage()]);

            return ['error' => 'No se pudo conectar a API Contactabilidad'];
        }

        // No records for the person.
        if ($response->status() === 404) {
            return [];
        }

        $data = $response->json();
        if ($response->successful() && is_array($data) && array_is_list($data)) {
            return $data;
        }

        Log::warning('API Contactabilidad lookup rejected', [
            'run' => $run,
            'endpoint' => $endpoint,
            'status' => $response->status(),
            'body' => mb_substr((string) $response->body(), 0, 1000),
        ]);

        $fault = is_array($data) ? (string) ($data['fault']['faultstring'] ?? '') : '';
        if (str_contains(strtolower($fault), 'no apiproduct match')) {
            return ['error' => 'Las credenciales de API Personas no tienen acceso a API Contactabilidad: hay que solicitarlo a MINSAL'];
        }
        $detail = $fault !== '' ? $fault : (is_array($data) ? json_encode($data['detail'] ?? $data, JSON_UNESCAPED_UNICODE) : '');

        return ['error' => 'Respuesta inválida de API Contactabilidad (HTTP ' . $response->status() . ')'
            . ($detail !== '' ? ': ' . mb_substr($detail, 0, 300) : '')];
    }

    private static function looksLikeExpiredToken(mixed $data): bool
    {
        $code = is_array($data) ? (string) ($data['fault']['detail']['errorcode'] ?? '') : '';

        return str_contains($code, 'access_token_expired') || str_contains($code, 'invalid_access_token');
    }

    private static function hasOwnCredentials(): bool
    {
        return filled(config('services.api_contactabilidad.key'))
            && filled(config('services.api_contactabilidad.secret'));
    }

    private function token(): string
    {
        if (! self::hasOwnCredentials()) {
            return (new ApiPersonasService())->token();
        }

        if ($token = Cache::get(self::TOKEN_CACHE_KEY)) {
            return $token;
        }

        $tokenUrl = config('services.api_contactabilidad.token_url') ?: config('services.api_personas.token_url');
        if (! filled($tokenUrl)) {
            throw new RuntimeException('Falta API_CONTACTABILIDAD_TOKEN_URL');
        }

        $response = Http::asForm()
            ->timeout((int) config('services.api_contactabilidad.timeout', 15))
            ->withBasicAuth(config('services.api_contactabilidad.key'), config('services.api_contactabilidad.secret'))
            ->post($tokenUrl, ['grant_type' => 'client_credentials']);

        $data = $response->json();
        if (! $response->successful() || empty($data['access_token'])) {
            throw new RuntimeException('API Contactabilidad token rechazado (HTTP ' . $response->status() . ')');
        }

        Cache::put(self::TOKEN_CACHE_KEY, $data['access_token'], max(60, (int) ($data['expires_in'] ?? 3600) - 60));

        return $data['access_token'];
    }

    private function forgetToken(): void
    {
        Cache::forget(self::hasOwnCredentials() ? self::TOKEN_CACHE_KEY : ApiPersonasService::CACHE_KEY);
    }

    private function get(string $path, array $query): \Illuminate\Http\Client\Response
    {
        return Http::withToken($this->token())
            ->acceptJson()
            ->timeout((int) config('services.api_contactabilidad.timeout', 15))
            ->retry(2, 500, fn ($e) => $e instanceof \Illuminate\Http\Client\ConnectionException, throw: false)
            ->get(self::baseUrl() . $path, $query);
    }
}
