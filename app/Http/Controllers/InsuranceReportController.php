<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\Insurance;
use App\Models\Patient;
use App\Services\ClaimLedgerReport;
use Illuminate\Http\Request;
use RuntimeException;

class InsuranceReportController extends Controller
{
    use RendersReports;

    public function insurer(Request $request, ClaimLedgerReport $svc)
    {
        [$from, $to] = $this->dateRange($request, now()->startOfYear()->toDateString());
        $report = null;

        if ($this->shouldRun($request)) {
            $f = ['by' => 'insurer', 'from' => $from, 'to' => $to, 'insurance_id' => $request->integer('insurance_id') ?: null];
            try {
                $report = $request->boolean('grouped') ? $svc->summary($f, 'Insurance ledger') : $svc->detail($f, 'Insurance ledger');
            } catch (RuntimeException $e) {
                return redirect()->route('settings.index')->withErrors([$e->getMessage()]);
            }
        }

        return $this->respond($request, 'Insurance ledger', $report, 'reports.forms.insurance-ledger',
            ['insurances' => Insurance::orderBy('iname')->get(), 'from' => $from, 'to' => $to]);
    }

    public function patient(Request $request, ClaimLedgerReport $svc)
    {
        [$from, $to] = $this->dateRange($request, now()->startOfYear()->toDateString());
        $report = null;

        if ($this->shouldRun($request)) {
            $patient = $request->filled('pno') ? Patient::where('pno', trim($request->pno))->first() : null;
            if ($request->filled('pno') && ! $patient) {
                return back()->withInput()->withErrors(['pno' => 'No patient found with number '.$request->pno.'.']);
            }

            $grouped = $request->boolean('grouped');
            $f = ['by' => ($grouped && $request->input('group_by') === 'company') ? 'insurer' : 'patient',
                  'from' => $from, 'to' => $to, 'patient_id' => $patient?->id, 'insurance_id' => $request->integer('insurance_id') ?: null];
            try {
                $report = $grouped ? $svc->summary($f, 'Patient ledger') : $svc->detail($f, 'Patient ledger');
            } catch (RuntimeException $e) {
                return redirect()->route('settings.index')->withErrors([$e->getMessage()]);
            }
        }

        return $this->respond($request, 'Patient ledger', $report, 'reports.forms.patient-ledger',
            ['insurances' => Insurance::orderBy('iname')->get(), 'from' => $from, 'to' => $to]);
    }
}
