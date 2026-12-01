<?php

namespace App\Services;

use App\Jobs\CheckDeceasedPatientsChunkJob;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One "Verificar defunciones" run over the patients of open Gestión Demanda
 * cases (API Personas, see DeceasedPatientChecker). There is at most one run at
 * a time; its progress lives in the cache so every editor sees the same bar.
 *
 * The work is done in chunks by CheckDeceasedPatientsChunkJob, each queueing the
 * next one. Each chain carries a token: starting or resuming a run issues a new
 * token, so an old chain that is still alive stops instead of running twice.
 */
class DeceasedCheckRun
{
    private const KEY = 'deceased-check:run';

    /** Patients per chunk, and the most a chunk may take (API Personas ≈ 0.5-1 s each). */
    public const CHUNK_SIZE = 25;
    public const CHUNK_SECONDS = 25;

    /** With no progress for this long the run is considered stalled and the page resumes it. */
    public const STALLED_AFTER_SECONDS = 90;

    /** A finished or stopped run stays on screen this long. */
    private const KEEP_FOR_SECONDS = 6 * 3600;

    /** Patients to check: not deceased yet, with an open case not marked "fallecido". */
    public static function patientsQuery(): Builder
    {
        return User::query()
            ->whereNull('deceased_datetime')
            ->whereHas('demandManagementWaitlists', fn ($q) => $q
                ->open()
                ->where(fn ($s) => $s->whereNull('status')->orWhere('status', '<>', 'fallecido')));
    }

    public static function state(): ?array
    {
        return Cache::get(self::KEY);
    }

    public static function isRunning(): bool
    {
        return (self::state()['status'] ?? null) === 'running';
    }

    public static function start(int $byUserId): array
    {
        $state = [
            'status' => 'running',
            'token' => (string) Str::uuid(),
            'total' => self::patientsQuery()->count(),
            'after_id' => 0,
            'checked' => 0,
            'alive' => 0,
            'deceased' => 0,
            'cases' => 0,
            'errors' => 0,
            'last_error' => null,
            'started_by' => $byUserId,
            'started_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'finished_at' => null,
        ];
        Cache::forget(self::KEY . ':stop');
        self::put($state);
        CheckDeceasedPatientsChunkJob::dispatch($state['token']);

        return $state;
    }

    /** Starts a new chain for a running run whose chain is gone (lost job, or the sync queue). */
    public static function resume(): void
    {
        $lock = Cache::lock(self::KEY . ':lock', self::CHUNK_SECONDS + 15);
        if (! $lock->get()) {
            return; // A chunk is running right now: nothing is stalled.
        }
        try {
            $state = self::state();
            if (($state['status'] ?? null) !== 'running') {
                return;
            }
            $state['token'] = (string) Str::uuid();
            $state['updated_at'] = now()->toIso8601String();
            self::put($state);
        } finally {
            $lock->release();
        }
        CheckDeceasedPatientsChunkJob::dispatch($state['token']);
    }

    public static function isStalled(): bool
    {
        $state = self::state();

        return ($state['status'] ?? null) === 'running'
            && now()->diffInSeconds($state['updated_at'], true) > self::STALLED_AFTER_SECONDS;
    }

    /**
     * Stops the run. When a chunk is running it is asked to stop after the
     * patient it is checking (it owns the state until then).
     */
    public static function stop(): void
    {
        $lock = Cache::lock(self::KEY . ':lock', self::CHUNK_SECONDS + 15);
        if ($lock->get()) {
            try {
                self::finish('stopped');
            } finally {
                $lock->release();
            }

            return;
        }
        Cache::put(self::KEY . ':stop', true, self::CHUNK_SECONDS + 60);
    }

    public static function dismiss(): void
    {
        if (! self::isRunning()) {
            Cache::forget(self::KEY);
        }
    }

    /**
     * Checks the next chunk of patients for the chain with this token. Returns
     * whether the chain should go on.
     */
    public static function processChunk(string $token, ?int $maxSeconds = null): bool
    {
        $lock = Cache::lock(self::KEY . ':lock', self::CHUNK_SECONDS + 15);
        if (! $lock->get()) {
            return false; // Another chunk is running: that chain carries on.
        }

        try {
            $state = self::state();
            if (($state['status'] ?? null) !== 'running' || $state['token'] !== $token) {
                return false;
            }
            if (Cache::pull(self::KEY . ':stop')) {
                self::finish('stopped');

                return false;
            }

            $users = self::patientsQuery()
                ->where('id', '>', $state['after_id'])
                ->orderBy('id')
                ->limit(self::CHUNK_SIZE)
                ->get();

            if ($users->isEmpty()) {
                self::put(array_merge($state, ['status' => 'finished', 'finished_at' => now()->toIso8601String(), 'updated_at' => now()->toIso8601String()]));

                return false;
            }

            $checker = new DeceasedPatientChecker();
            $deadline = microtime(true) + ($maxSeconds ?? self::CHUNK_SECONDS);

            foreach ($users as $user) {
                $result = $checker->check($user, $state['started_by']);
                $state['checked']++;
                $state['after_id'] = $user->id;
                match ($result['result']) {
                    DeceasedPatientChecker::DECEASED => $state['deceased']++,
                    DeceasedPatientChecker::ALIVE => $state['alive']++,
                    default => $state['errors']++,
                };
                $state['cases'] += $result['cases'] ?? 0;
                if (isset($result['error'])) {
                    $state['last_error'] = $result['error'];
                }
                $state['updated_at'] = now()->toIso8601String();

                // Stopped from the page meanwhile: keep what was done, go no further.
                if (Cache::pull(self::KEY . ':stop')) {
                    self::put(array_merge($state, ['status' => 'stopped', 'finished_at' => now()->toIso8601String()]));

                    return false;
                }
                self::put($state);

                if (microtime(true) >= $deadline) {
                    break;
                }
            }

            return true;
        } finally {
            $lock->release();
        }
    }

    private static function finish(string $status): void
    {
        $state = self::state();
        if (($state['status'] ?? null) === 'running') {
            self::put(array_merge($state, ['status' => $status, 'finished_at' => now()->toIso8601String()]));
        }
    }

    private static function put(array $state): void
    {
        Cache::put(self::KEY, $state, self::KEEP_FOR_SECONDS);
    }
}
