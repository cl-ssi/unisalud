<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Commune;
use App\Models\ContactPoint;
use App\Models\DemandManagementWaitlist;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * "Comprobar datos demográficos": offers the addresses, phones and email that
 * API Contactabilidad has for a patient, and saves the ones the user picks
 * the same way the waitlist import does (home address; phone/home,
 * phone/mobile and email/work contact points).
 */
class DemographicDataUpdater
{
    public const KEEP = 'keep';

    /** Form field => [API field, system, use, label]. */
    public const CONTACT_FIELDS = [
        'mobile_phone' => ['telefono_movil', 'phone', 'mobile', 'Teléfono móvil'],
        'home_phone'   => ['telefono_fijo', 'phone', 'home', 'Teléfono fijo'],
        'email'        => ['correo_electronico', 'email', 'work', 'Email'],
    ];

    public function __construct(protected ApiContactabilidadService $api = new ApiContactabilidadService())
    {
    }

    /** API data for the patient, or ['error' => ...]. */
    public function lookup(?User $user): array
    {
        $identifier = $user?->identifiers()->where('cod_con_identifier_type_id', 1)->orderBy('created_at')->first();
        if (! $identifier || blank($identifier->value)) {
            return ['error' => 'Paciente sin RUN'];
        }

        return $this->api->lookup($identifier->value, $identifier->dv);
    }

    public static function currentAddress(?User $user): ?string
    {
        $address = $user?->addresses()->where('use', 'home')->first() ?? $user?->address;
        if (! $address) {
            return null;
        }
        $text = trim(preg_replace('/\s+/', ' ', implode(' ', [$address->text, $address->line, $address->suburb])));
        $commune = $address->commune_id ? Commune::find($address->commune_id)?->name : null;

        return $text === '' && ! $commune ? null : trim($text . ($commune ? ', ' . $commune : ''), ', ');
    }

    public static function currentContact(?User $user, string $field): ?string
    {
        [, $system, $use] = self::CONTACT_FIELDS[$field];

        return $user?->contactPoints()->where('use', $use)->where('system', $system)->orderBy('created_at')->value('value');
    }

    /** Address options for the radio: index => label, newest first. */
    public static function addressOptions(array $lookup): array
    {
        $options = [];
        foreach ($lookup['addresses'] ?? [] as $i => $record) {
            $text = self::addressText($record);
            if ($text !== '') {
                $options[(string) $i] = $text;
            }
        }

        return $options;
    }

    public static function addressDescriptions(array $lookup): array
    {
        $out = [];
        foreach ($lookup['addresses'] ?? [] as $i => $record) {
            $out[(string) $i] = self::sourceText($record, $record['glosa_tipo_direccion'] ?? null);
        }

        return $out;
    }

    /**
     * Distinct values of one contact field: value => label, newest first.
     *
     * @return array{options: array<string, string>, descriptions: array<string, string>}
     */
    public static function contactOptions(array $lookup, string $field): array
    {
        $apiField = self::CONTACT_FIELDS[$field][0];
        $options = $descriptions = [];
        foreach ($lookup['contacts'] ?? [] as $record) {
            $value = self::normalizeContact($field, $record[$apiField] ?? null);
            if ($value === null || isset($options[$value])) {
                continue;
            }
            $options[$value] = $value;
            $descriptions[$value] = self::sourceText($record);
        }

        return ['options' => $options, 'descriptions' => $descriptions];
    }

    /**
     * Save the picked values. $data: address => index|keep, plus one key of
     * CONTACT_FIELDS => value|keep each. Returns the changes made, as text.
     *
     * @return string[]
     */
    public function apply(DemandManagementWaitlist $waitlist, array $lookup, array $data): array
    {
        $user = $waitlist->user;
        $changes = [];

        DB::transaction(function () use ($user, $waitlist, $lookup, $data, &$changes) {
            $pick = $data['address'] ?? self::KEEP;
            if ($pick !== self::KEEP && is_array($record = $lookup['addresses'][(int) $pick] ?? null)) {
                $old = self::currentAddress($user);
                $this->saveAddress($user, $record);
                $new = self::currentAddress($user);
                if ($old !== $new) {
                    $changes[] = 'Dirección: ' . ($old ?: '(vacía)') . ' → ' . $new;
                }
            }

            foreach (self::CONTACT_FIELDS as $field => [, $system, $use, $label]) {
                $value = $data[$field] ?? self::KEEP;
                // Only values the API offered are saved.
                if ($value === self::KEEP || ! array_key_exists($value, self::contactOptions($lookup, $field)['options'])) {
                    continue;
                }
                $old = self::currentContact($user, $field);
                if ((string) $old === (string) $value) {
                    continue;
                }
                $point = $user->contactPoints()->where('use', $use)->where('system', $system)->orderBy('created_at')->first()
                    ?? new ContactPoint(['user_id' => $user->id, 'system' => $system, 'use' => $use]);
                $point->fill(['value' => $value, 'actually' => 0])->save();
                $changes[] = $label . ': ' . ($old ?: '(vacío)') . ' → ' . $value;
            }

            if ($changes) {
                $waitlist->events()->create([
                    'registered_at'    => now(),
                    'text'             => "Datos demográficos actualizados desde API Contactabilidad (MINSAL):\n- " . implode("\n- ", $changes),
                    'register_user_id' => auth()->id(),
                ]);
            }
        });

        return $changes;
    }

    private function saveAddress(User $user, array $record): void
    {
        $address = $user->addresses()->where('use', 'home')->first()
            ?? new Address(['user_id' => $user->id]);

        $communeId = null;
        $code = trim((string) ($record['cod_comuna'] ?? ''));
        if ($code !== '') {
            $communeId = Commune::whereIn('code_deis', array_unique([$code, ltrim($code, '0')]))->value('id');
        }

        $via = strtolower(trim((string) ($record['glosa_via'] ?? '')));

        $address->fill([
            'use'        => 'home',
            'type'       => 'physical',
            'text'       => self::clean($record['direccion'] ?? null),
            'line'       => self::clean($record['numero_direccion'] ?? null),
            'suburb'     => self::clean($record['resto_direccion'] ?? null),
            'commune_id' => $communeId ?? $address->commune_id,
            'via'        => match (true) {
                in_array($via, ['calle', 'pasaje', 'avenida'], true) => $via,
                $via !== '' => 'otro',
                default => $address->via,
            },
        ]);
        $address->save();
    }

    private static function addressText(array $record): string
    {
        $text = trim(preg_replace('/\s+/', ' ', implode(' ', array_filter([
            self::clean($record['direccion'] ?? null),
            self::clean($record['numero_direccion'] ?? null),
            self::clean($record['resto_direccion'] ?? null),
        ]))));
        $commune = self::clean($record['glosa_comuna'] ?? null);

        return $text === '' ? '' : $text . ($commune ? ', ' . $commune : '');
    }

    private static function sourceText(array $record, ?string $prefix = null): string
    {
        $date = ApiContactabilidadService::recordDate($record);

        return implode(' · ', array_filter([
            self::clean($prefix),
            self::clean($record['origen'] ?? null) ? 'Fuente: ' . self::clean($record['origen']) : null,
            $date ? 'Informada ' . \Illuminate\Support\Carbon::parse($date)->format('d-m-Y') : null,
        ]));
    }

    private static function normalizeContact(string $field, mixed $value): ?string
    {
        $value = self::clean($value);
        if ($value === null) {
            return null;
        }

        return $field === 'email' ? strtolower($value) : (preg_replace('/[^\d+]/', '', $value) ?: null);
    }

    private static function clean(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || strtolower($value) === 'null' ? null : $value;
    }
}
