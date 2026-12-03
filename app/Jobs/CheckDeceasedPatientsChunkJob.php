<?php

namespace App\Jobs;

use App\Services\DeceasedCheckRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * One chunk of a "Verificar defunciones" run (see DeceasedCheckRun); queues the
 * next chunk when there is more to do. On the sync queue (local development) it
 * does one chunk only: the progress widget asks for the next one as it polls,
 * instead of the whole run blocking the request.
 */
class CheckDeceasedPatientsChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = DeceasedCheckRun::CHUNK_SECONDS + 60;

    public function __construct(public string $token)
    {
    }

    public function handle(): void
    {
        $sync = config('queue.default') === 'sync';
        $more = DeceasedCheckRun::processChunk($this->token, $sync ? 5 : null);

        if ($more && ! $sync) {
            // Before a retry pass the run pauses: wait it out instead of spinning.
            $resumeAt = DeceasedCheckRun::state()['resume_at'] ?? null;
            $delay = $resumeAt ? max(0, (int) ceil(now()->diffInSeconds($resumeAt, false))) : 0;
            self::dispatch($this->token)->delay($delay);
        }
    }
}
