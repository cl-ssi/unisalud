<?php

namespace App\Console\Commands;

use App\Models\DemandManagementWaitlist;
use App\Models\User;
use App\Services\ApiPersonasService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * For the patients with closed Gestión Demanda cases, compares the death date
 * MINSAL API Personas reports (fechaDefuncion) with the one recorded here: the
 * F_SALIDA of cases closed with C_SALIDA 9 (Fallecimiento) and the patient's
 * deceased_datetime. Changes nothing: writes an Excel with the patients whose
 * dates differ, plus a sheet with the patients API Personas didn't answer for.
 */
class CompareDeathDates extends Command
{
    protected $signature = 'waitlist:compare-death-dates
        {--limit=0 : Check at most this many patients (0 = all)}
        {--sleep=200 : Pause between API Personas calls, in milliseconds}
        {--output= : Path of the .xlsx (default storage/app/comparacion-defunciones-<fecha>.xlsx)}';

    protected $description = 'Compare death dates of patients with closed Gestión Demanda cases against MINSAL API Personas (Excel of differences)';

    private const DEATH_EXIT_CODE = '9';

    private const HEADINGS = [
        'Tipo', 'RUN', 'Nombre', 'ID paciente', 'ID caso', 'SIGTE_ID', 'F_ENTRADA', 'F_SALIDA', 'C_SALIDA',
        'Fecha defunción paciente (unisalud)', 'Fecha defunción API Personas', 'Diferencia (días)',
    ];

    public function handle(ApiPersonasService $personas): int
    {
        if (! ApiPersonasService::isConfigured()) {
            $this->error('API Personas is not configured (API_PERSONAS_*).');

            return self::FAILURE;
        }

        $limit = max(0, (int) $this->option('limit'));
        $sleepMs = max(0, (int) $this->option('sleep'));

        $users = User::query()
            ->whereHas('demandManagementWaitlists', fn ($q) => $q->discharged())
            ->with([
                'identifiers' => fn ($q) => $q->where('cod_con_identifier_type_id', 1)->orderBy('created_at'),
                'demandManagementWaitlists' => fn ($q) => $q->discharged(),
            ])
            ->orderBy('id')
            ->when($limit > 0, fn ($q) => $q->limit($limit))
            ->get();

        $this->info("Patients with closed cases: {$users->count()}");

        $rows = [];
        $failed = [];      // user id => error
        $retry = [];       // users that failed with a temporary error (SRCEI intermittency)
        $same = 0;

        $bar = $this->output->createProgressBar($users->count());
        foreach ($users as $user) {
            $result = $this->lookup($personas, $user);
            if (isset($result['error'])) {
                $failed[$user->id] = $result['error'];
                if (! empty($result['transient'])) {
                    $retry[] = $user;
                }
            } else {
                $diff = $this->differences($user, $result['date']);
                $diff ? array_push($rows, ...$diff) : $same++;
            }
            $bar->advance();
            usleep($sleepMs * 1000);
        }
        $bar->finish();
        $this->newLine();

        // One more pass for the temporary errors, after a pause.
        if ($retry) {
            $this->comment('Retrying ' . count($retry) . ' temporary error(s) in 30 s...');
            sleep(30);
            foreach ($retry as $user) {
                $result = $this->lookup($personas, $user);
                if (! isset($result['error'])) {
                    unset($failed[$user->id]);
                    $diff = $this->differences($user, $result['date']);
                    $diff ? array_push($rows, ...$diff) : $same++;
                } else {
                    $failed[$user->id] = $result['error'];
                }
                usleep($sleepMs * 1000);
            }
        }

        $path = $this->option('output') ?: storage_path('app/comparacion-defunciones-' . now()->format('Y-m-d_His') . '.xlsx');
        $this->writeExcel($path, $rows, $failed, $users->keyBy('id'));

        $this->table(['Patients', 'Same date / no death', 'With differences', 'Rows', 'API errors'], [[
            $users->count(), $same, collect($rows)->pluck(3)->unique()->count(), count($rows), count($failed),
        ]]);
        $this->info("Excel: {$path}");

        return self::SUCCESS;
    }

    /** ['date' => Y-m-d|null] or ['error' => ..., 'transient' => bool]. */
    private function lookup(ApiPersonasService $personas, User $user): array
    {
        $identifier = $user->identifiers->first();
        if (! $identifier || blank($identifier->value)) {
            return ['error' => 'Paciente sin RUN'];
        }

        $person = $personas->find($identifier->value, $identifier->dv);
        if (ApiPersonasService::isTransientError($person)) {
            usleep(1_500_000);
            $person = $personas->find($identifier->value, $identifier->dv);
        }
        if (isset($person['error'])) {
            return ['error' => $person['error'], 'transient' => ApiPersonasService::isTransientError($person)];
        }
        if (! ApiPersonasService::hasDeathDateField($person)) {
            return ['error' => 'La respuesta no trae fechaDefuncion'];
        }

        return ['date' => ApiPersonasService::deathDate($person)];
    }

    /**
     * Excel rows for this patient where the recorded date and the API date
     * disagree; [] when everything matches (or neither side has a death).
     */
    private function differences(User $user, ?string $apiDate): array
    {
        $patientDate = $user->deceased_datetime ? Carbon::parse($user->deceased_datetime)->format('Y-m-d') : null;
        $deathCases = $user->demandManagementWaitlists
            ->filter(fn ($case) => ltrim(trim((string) $case->exit_code), '0') === self::DEATH_EXIT_CODE);

        $rows = [];
        foreach ($deathCases as $case) {
            $exitDate = $case->exit_date?->format('Y-m-d');
            if ($exitDate === $apiDate) {
                continue;
            }
            $type = $apiDate ? 'F_SALIDA (egreso por fallecimiento) distinta a API' : 'Egreso por fallecimiento, API sin fecha de defunción';
            $rows[] = $this->row($type, $user, $case, $patientDate, $apiDate, $exitDate);
        }

        if ($patientDate !== $apiDate && ($patientDate || $apiDate)) {
            $type = match (true) {
                $patientDate && $apiDate => 'Fecha defunción del paciente distinta a API',
                (bool) $patientDate => 'Paciente fallecido en unisalud, API sin fecha de defunción',
                $deathCases->isNotEmpty() => 'API informa defunción, paciente sin fecha en unisalud',
                default => 'API informa defunción, sin egreso por fallecimiento ni fecha en unisalud',
            };
            $rows[] = $this->row($type, $user, null, $patientDate, $apiDate, $patientDate);
        }

        return $rows;
    }

    private function row(string $type, User $user, ?DemandManagementWaitlist $case, ?string $patientDate, ?string $apiDate, ?string $comparedDate): array
    {
        $identifier = $user->identifiers->first();

        return [
            $type,
            $identifier ? $identifier->value . '-' . $identifier->dv : '',
            trim("{$user->given} {$user->fathers_family} {$user->mothers_family}"),
            $user->id,
            $case?->id,
            $case?->sigte_id,
            $case?->entry_date?->format('d-m-Y'),
            $case?->exit_date?->format('d-m-Y'),
            $case?->exit_code,
            $patientDate ? Carbon::parse($patientDate)->format('d-m-Y') : null,
            $apiDate ? Carbon::parse($apiDate)->format('d-m-Y') : null,
            ($comparedDate && $apiDate) ? (int) Carbon::parse($comparedDate)->diffInDays(Carbon::parse($apiDate), false) : null,
        ];
    }

    private function writeExcel(string $path, array $rows, array $failed, $users): void
    {
        $book = new Spreadsheet();

        $sheet = $book->getActiveSheet()->setTitle('Diferencias');
        $sheet->fromArray([self::HEADINGS, ...$rows], null, 'A1', true);
        $this->format($sheet, count(self::HEADINGS));

        $errors = $book->createSheet()->setTitle('Sin respuesta API');
        $data = [['RUN', 'Nombre', 'ID paciente', 'Error']];
        foreach ($failed as $userId => $error) {
            $user = $users[$userId];
            $identifier = $user->identifiers->first();
            $data[] = [
                $identifier ? $identifier->value . '-' . $identifier->dv : '',
                trim("{$user->given} {$user->fathers_family} {$user->mothers_family}"),
                $userId,
                $error,
            ];
        }
        $errors->fromArray($data, null, 'A1', true);
        $this->format($errors, 4);

        $book->setActiveSheetIndex(0);
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        (new Xlsx($book))->save($path);
    }

    private function format($sheet, int $columns): void
    {
        $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columns);
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$last}1");
        foreach (range(1, $columns) as $i) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
    }
}
