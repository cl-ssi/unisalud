<?php

namespace App\Services;

use App\Models\DemandManagementWaitlist;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Checks one patient against MINSAL API Personas and, when it has a death date
 * (fechaDefuncion), saves it on the patient and marks their Gestión Demanda
 * cases as "fallecido".
 */
class DeceasedPatientChecker
{
    public const ALIVE = 'alive';
    public const DECEASED = 'deceased';
    public const NO_DEATH_FIELD = 'no_death_field';
    public const ERROR = 'error';

    private const RETRY_PAUSE_MS = 1500;

    public function __construct(protected ApiPersonasService $personas = new ApiPersonasService())
    {
    }

    /**
     * @return array{result: string, date?: string, cases?: int, error?: string, transient?: bool}
     */
    public function check(User $user, ?int $byUserId = null): array
    {
        $identifier = $user->identifiers()->where('cod_con_identifier_type_id', 1)->orderBy('created_at')->first();
        if (! $identifier || blank($identifier->value)) {
            return ['result' => self::ERROR, 'error' => 'Paciente sin RUN'];
        }

        $person = $this->personas->find($identifier->value, $identifier->dv);
        if (ApiPersonasService::isTransientError($person)) {
            // SRCEI behind API Personas is intermittent: one more try after a short pause.
            usleep(self::RETRY_PAUSE_MS * 1000);
            $person = $this->personas->find($identifier->value, $identifier->dv);
        }
        if (isset($person['error'])) {
            return ['result' => self::ERROR, 'error' => $person['error'], 'transient' => ApiPersonasService::isTransientError($person)];
        }

        $date = ApiPersonasService::deathDate($person);
        if (! $date) {
            return ['result' => ApiPersonasService::hasDeathDateField($person) ? self::ALIVE : self::NO_DEATH_FIELD];
        }

        return ['result' => self::DECEASED, 'date' => $date, 'cases' => $this->markDeceased($user, $date, $byUserId)];
    }

    /**
     * Saves the death date on the patient and marks their cases that are not
     * "fallecido" yet; each one gets an entry in its history. Returns the
     * number of cases changed.
     */
    public function markDeceased(User $user, string $date, ?int $byUserId = null): int
    {
        return DB::transaction(function () use ($user, $date, $byUserId) {
            if (blank($user->deceased_datetime)) {
                $user->forceFill(['deceased_datetime' => $date])->save();
            }

            $cases = DemandManagementWaitlist::query()
                ->where('user_id', $user->id)
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '<>', 'fallecido'))
                ->get();

            $text = 'Fallecido según API Personas MINSAL (fecha de defunción ' . Carbon::parse($date)->format('d-m-Y') . ')';
            foreach ($cases as $case) {
                $case->update(['status' => 'fallecido']);
                $case->events()->create([
                    'status' => 'fallecido',
                    'registered_at' => now(),
                    'text' => $text,
                    'register_user_id' => $byUserId ?? auth()->id() ?? User::query()->value('id'),
                ]);
            }

            return $cases->count();
        });
    }
}
