<?php

namespace App\Http\Controllers;

use App\Models\ClaimBatch;
use App\Services\ClaimBatchService;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Excel upload format: invoice_date, pno, pname, invoice_no, insurance, scheme/service, account_no, amount.
 * A file can contain several insurance companies. The upload becomes a pending claim batch to review, then post.
 */
class ClaimImportController extends Controller
{
    private const MAX_ROWS = 5000;

    // Accepted header names (lower-case, letters and digits only) for each column.
    private const HEADERS = [
        'claim_date' => ['invoicedate', 'date', 'claimdate', 'servicedate'],
        'pno'        => ['pno', 'patientno', 'patientnumber', 'patno', 'patientnum'],
        'pname'      => ['pname', 'patientname', 'name'],
        'invoice_no' => ['invoiceno', 'invoicenumber', 'invoice', 'invno'],
        'insurance'  => ['insurance', 'insurancecompany', 'insurancecode', 'insurancename', 'icode', 'iname', 'company'],
        'service'    => ['schemeservice', 'schemeorservice', 'scheme', 'service', 'services', 'serviceoffered'],
        'account_no' => ['accountno', 'accountnumber', 'acctno', 'schemeaccountno', 'schemeaccountnumber', 'memberno'],
        'amount'     => ['amount', 'claimamount', 'claimedamount', 'total'],
    ];

    public function create()
    {
        return view('claims.import-create', ['batches' => ClaimBatch::where('source', 'excel')->orderByDesc('id')->limit(10)->get()]);
    }

    public function template()
    {
        return response()->streamDownload(function () {
            echo "invoice_date,pno,pname,invoice_no,insurance,scheme/service,account_no,amount\n";
            echo "2026-12-01,P-1001,Jane Wanjiru,INV-5001,DB8293,Outpatient consultation,ACC-778,2500.00\n";
        }, 'claims-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function store(Request $request, ClaimBatchService $service)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240']]);

        try {
            $sheet = IOFactory::load($request->file('file')->getRealPath())->getActiveSheet();
            $raw = $sheet->toArray(null, true, false, false);   // raw values: dates arrive as Excel serials
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => 'The file could not be read. Use .xlsx or .csv with the header row from the template.']);
        }

        if (count($raw) < 2) {
            return back()->withErrors(['file' => 'The file has no data rows.']);
        }
        if (count($raw) - 1 > self::MAX_ROWS) {
            return back()->withErrors(['file' => 'Too many rows. Upload at most '.self::MAX_ROWS.' rows at a time.']);
        }

        $map = $this->mapHeaders(array_shift($raw));
        foreach (['claim_date' => 'invoice_date', 'pno' => 'pno', 'invoice_no' => 'invoice_no', 'insurance' => 'insurance', 'amount' => 'amount'] as $key => $label) {
            if (! isset($map[$key])) {
                return back()->withErrors(['file' => "Missing column '{$label}'. Download the template to see the expected headers."]);
            }
        }

        $rows = [];
        foreach ($raw as $i => $line) {
            if (! array_filter($line, fn ($v) => $v !== null && trim((string) $v) !== '')) {
                continue;   // blank row
            }
            $get = fn ($key) => isset($map[$key]) ? $this->clean($line[$map[$key]] ?? null) : null;
            $rows[] = [
                'row_no'         => $i + 2,                       // the row number in the Excel sheet (header is row 1)
                'claim_date'     => $this->date($line[$map['claim_date']] ?? null),
                'pno'            => $get('pno'),
                'pname'          => $get('pname'),
                'invoice_no'     => $get('invoice_no'),
                'insurance_text' => $get('insurance'),
                'service'        => $get('service'),
                'account_no'     => $get('account_no'),
                'amount'         => $this->number($line[$map['amount']] ?? null),
            ];
        }
        if (! $rows) {
            return back()->withErrors(['file' => 'The file has no data rows.']);
        }

        $batch = $service->stage('excel', $rows, $request->file('file')->getClientOriginalName());

        return redirect()->route('claims.batches.show', $batch);
    }

    // ---- helpers -------------------------------------------------------------

    private function mapHeaders(array $header): array
    {
        $map = [];
        foreach ($header as $index => $title) {
            $key = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $title));
            foreach (self::HEADERS as $field => $aliases) {
                if (! isset($map[$field]) && in_array($key, $aliases, true)) {
                    $map[$field] = $index;
                }
            }
        }
        return $map;
    }

    private function clean($v): ?string
    {
        if ($v === null) return null;
        if (is_float($v) && floor($v) == $v) $v = (int) $v;   // 12345.0 -> 12345
        $v = trim((string) $v);
        return $v === '' ? null : $v;
    }

    private function number($v): ?float
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v)) return round((float) $v, 2);
        $s = str_replace([',', ' '], '', (string) $v);
        return is_numeric($s) ? round((float) $s, 2) : null;
    }

    /** Excel date serials, ISO dates and day-first dates (01/12/2026 is 1 December). Anything else is null. */
    private function date($v): ?string
    {
        if ($v === null || $v === '') return null;
        try {
            if (is_numeric($v)) {
                return ($v > 20000 && $v < 80000) ? ExcelDate::excelToDateTimeObject($v)->format('Y-m-d') : null;
            }
            $s = trim((string) $v);
            if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{2}|\d{4})$#', $s, $m)) {
                $y = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];
                return checkdate((int) $m[2], (int) $m[1], $y) ? sprintf('%04d-%02d-%02d', $y, $m[2], $m[1]) : null;
            }
            $t = strtotime($s);
            return $t ? date('Y-m-d', $t) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
