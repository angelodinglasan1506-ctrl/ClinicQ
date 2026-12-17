<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ConsultationRecord;
use App\Models\InventoryTransaction;
use App\Models\QueueRecord;
use App\Models\AuditLog;
use App\Enums\Permission;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $canViewClinicalReports = $request->user()->hasPermission(Permission::ViewClinicalReports);
        Gate::authorize($canViewClinicalReports
            ? Permission::ViewClinicalReports->value
            : Permission::ViewOperationalReports->value);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = $filters['from'] ?? today()->subDays(29)->toDateString();
        $to = $filters['to'] ?? today()->toDateString();
        $toExclusive = CarbonImmutable::parse($to)->addDay()->toDateString().' 00:00:00';

        $visitsByDay = ConsultationRecord::query()
            ->selectRaw('DATE(encountered_at) as visit_date, COUNT(*) as visit_count')
            ->where('encountered_at', '>=', $from.' 00:00:00')
            ->where('encountered_at', '<', $toExclusive)
            ->groupByRaw('DATE(encountered_at)')
            ->orderBy('visit_date')
            ->get();

        $commonDiagnoses = $canViewClinicalReports ? ConsultationRecord::query()
            ->selectRaw('diagnosis, COUNT(*) as diagnosis_count')
            ->whereNotNull('diagnosis')
            ->where('diagnosis', '!=', '')
            ->where('encountered_at', '>=', $from.' 00:00:00')
            ->where('encountered_at', '<', $toExclusive)
            ->groupBy('diagnosis')
            ->orderByDesc('diagnosis_count')
            ->limit(10)
            ->get() : collect();

        $hourExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', appointment_slots.starts_at) AS INTEGER)"
            : 'HOUR(appointment_slots.starts_at)';

        $peakHours = Appointment::query()
            ->join('appointment_slots', 'appointments.appointment_slot_id', '=', 'appointment_slots.id')
            ->selectRaw($hourExpression.' as appointment_hour, COUNT(*) as appointment_count')
            ->where('appointment_slots.starts_at', '>=', $from.' 00:00:00')
            ->where('appointment_slots.starts_at', '<', $toExclusive)
            ->whereNotIn('appointments.status', ['cancelled', 'rejected', 'no_show'])
            ->groupBy('appointment_hour')
            ->orderByDesc('appointment_count')
            ->limit(5)
            ->get();

        $inventoryUsage = InventoryTransaction::query()
            ->with('inventoryItem')
            ->where('type', 'stock_out')
            ->where('created_at', '>=', $from.' 00:00:00')
            ->where('created_at', '<', $toExclusive)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => $canViewClinicalReports ? 'clinic.clinical_report_viewed' : 'clinic.operational_report_viewed',
            'subject_type' => null,
            'subject_id' => null,
            'metadata' => ['from' => $from, 'to' => $to],
        ]);

        return view('clinic.reports.index', [
            'from' => $from,
            'to' => $to,
            'visitsByDay' => $visitsByDay,
            'commonDiagnoses' => $commonDiagnoses,
            'peakHours' => $peakHours,
            'inventoryUsage' => $inventoryUsage,
            'queueCount' => QueueRecord::query()->whereBetween('queue_date', [$from, $to])->count(),
            'canViewClinicalReports' => $canViewClinicalReports,
        ]);
    }

    public function export(Request $request): Response
    {
        $canViewClinicalReports = $request->user()->hasPermission(Permission::ViewClinicalReports);
        Gate::authorize($canViewClinicalReports
            ? Permission::ViewClinicalReports->value
            : Permission::ViewOperationalReports->value);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = $filters['from'] ?? today()->subDays(29)->toDateString();
        $to = $filters['to'] ?? today()->toDateString();
        $toExclusive = CarbonImmutable::parse($to)->addDay()->toDateString().' 00:00:00';

        $csv = fopen('php://temp', 'r+');
        abort_if($csv === false, 500, 'Unable to create the report export.');
        $headers = ['Visit date', 'Queue number', 'Appointment status'];

        if ($canViewClinicalReports) {
            $headers[] = 'Diagnosis';
        }

        fputcsv($csv, $headers, ',', '"', '');

        ConsultationRecord::query()
            ->select($canViewClinicalReports
                ? ['id', 'appointment_id', 'encountered_at', 'diagnosis']
                : ['id', 'appointment_id', 'encountered_at'])
            ->with('appointment.queueRecord')
            ->where('encountered_at', '>=', $from.' 00:00:00')
            ->where('encountered_at', '<', $toExclusive)
            ->orderBy('encountered_at')
            ->chunk(200, function ($consultations) use ($csv, $canViewClinicalReports): void {
                foreach ($consultations as $consultation) {
                    $row = [
                        $consultation->encountered_at->toDateString(),
                        $consultation->appointment?->queueRecord?->queue_number,
                        $consultation->appointment?->status ?? 'walk_in',
                    ];

                    if ($canViewClinicalReports) {
                        $diagnosis = $consultation->diagnosis;

                        if ($diagnosis !== null && preg_match('/^\s*[=+\-@]/', $diagnosis) === 1) {
                            $diagnosis = "'".$diagnosis;
                        }

                        $row[] = $diagnosis;
                    }

                    fputcsv($csv, $row, ',', '"', '');
                }
            });

        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);
        abort_if($content === false, 500, 'Unable to generate the report export.');

        AuditLog::query()->create([
            'user_id' => $request->user()->id,
            'action' => $canViewClinicalReports ? 'clinic.clinical_report_exported' : 'clinic.operational_report_exported',
            'subject_type' => null,
            'subject_id' => null,
            'metadata' => ['from' => $from, 'to' => $to],
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="clinicq-visits-'.$from.'-'.$to.'.csv"',
        ]);
    }
}
