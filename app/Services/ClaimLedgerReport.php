<?php

namespace App\Services;

use App\Models\Insurance;
use App\Models\Patient;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Insurance and patient ledgers, built from the insurance control account on the shared GL.
 * $f = ['by' => 'insurer'|'patient', 'from', 'to', 'insurance_id' => ?, 'patient_id' => ?]
 */
class ClaimLedgerReport
{
    private function base(array $f): array
    {
        $dim = $f['by'] === 'patient' ? 'patient_id' : 'insurance_company_id';
        $q = DB::table('journal_lines as jl')->join('journals as j', 'j.id', '=', 'jl.journal_id')
            ->where('jl.account_id', Setting::account_id('insurance_control'))
            ->whereNotNull("jl.{$dim}");
        if (! empty($f['insurance_id'])) $q->where('jl.insurance_company_id', $f['insurance_id']);
        if (! empty($f['patient_id'])) $q->where('jl.patient_id', $f['patient_id']);

        return [$q, $dim];
    }

    /** Opening, claims, discounts, remittances and closing per group. Reversals net off inside their own column. */
    private function totals(array $f): array
    {
        [$q, $dim] = $this->base($f);

        return $q->where('j.journal_date', '<=', $f['to'])
            ->selectRaw("jl.{$dim} as gid,
                SUM(CASE WHEN j.journal_date < ? THEN jl.debit - jl.credit ELSE 0 END) AS opening,
                SUM(CASE WHEN j.journal_date BETWEEN ? AND ? AND j.source_type = 'claim' THEN jl.debit - jl.credit ELSE 0 END) AS claims,
                SUM(CASE WHEN j.journal_date BETWEEN ? AND ? AND j.source_type = 'discount' THEN jl.credit - jl.debit ELSE 0 END) AS discounts,
                SUM(CASE WHEN j.journal_date BETWEEN ? AND ? AND j.source_type = 'remittance' THEN jl.credit - jl.debit ELSE 0 END) AS remittances,
                SUM(jl.debit - jl.credit) AS closing",
                [$f['from'], $f['from'], $f['to'], $f['from'], $f['to'], $f['from'], $f['to']])
            ->groupBy("jl.{$dim}")->get()->keyBy(fn ($r) => (int) $r->gid)->all();
    }

    private function insurerNames(array $ids): array
    {
        return Insurance::whereIn('id', $ids)->pluck('iname', 'id')->all();
    }

    private function patients(array $ids): array
    {
        return Patient::whereIn('id', $ids)->get(['id', 'pno', 'pname'])->keyBy('id')->all();
    }

    private function subtitle(array $f): string
    {
        $s = Carbon::parse($f['from'])->format('d M Y').' to '.Carbon::parse($f['to'])->format('d M Y');
        if (! empty($f['insurance_id'])) $s .= ' | '.($this->insurerNames([$f['insurance_id']])[$f['insurance_id']] ?? '');
        if (! empty($f['patient_id'])) { $p = $this->patients([$f['patient_id']])[$f['patient_id']] ?? null; $s .= $p ? " | {$p->pno} {$p->pname}" : ''; }

        return $s;
    }

    public function summary(array $f, string $title): array
    {
        $totals = $this->totals($f);
        $byPatient = $f['by'] === 'patient';
        $ids = array_keys($totals);
        $insurers = $byPatient ? [] : $this->insurerNames($ids);
        $patients = $byPatient ? $this->patients($ids) : [];

        $lines = [];
        foreach ($totals as $id => $t) {
            $other = $t->closing - $t->opening - $t->claims + $t->discounts + $t->remittances;
            if (max(abs($t->opening), abs($t->claims), abs($t->discounts), abs($t->remittances), abs($t->closing), abs($other)) < 0.005) {
                continue;
            }
            $label = $byPatient ? [$patients[$id]->pno ?? '', $patients[$id]->pname ?? "#{$id}"] : [$insurers[$id] ?? "#{$id}"];
            $lines[] = ['sort' => mb_strtolower(end($label)), 'label' => $label,
                        'n' => [(float) $t->opening, (float) $t->claims, (float) $t->discounts, (float) $t->remittances, (float) $other, (float) $t->closing]];
        }
        usort($lines, fn ($a, $b) => $a['sort'] <=> $b['sort']);

        $showOther = collect($lines)->contains(fn ($l) => abs($l['n'][4]) > 0.004);
        $pick = fn (array $n) => $showOther ? $n : [$n[0], $n[1], $n[2], $n[3], $n[5]];

        $rows = [];
        $sum = array_fill(0, 6, 0.0);
        foreach ($lines as $l) {
            foreach ($l['n'] as $i => $v) $sum[$i] += $v;
            $rows[] = ['cells' => array_merge($l['label'], $pick($l['n']))];
        }
        $rows[] = ['type' => 'total', 'cells' => array_merge($byPatient ? ['', 'Total'] : ['Total'], $pick($sum))];

        $lead = $byPatient ? ['Patient no.', 'Patient name'] : ['Insurance company'];
        $cols = array_merge($lead, ['Opening balance', 'Claims', 'Discounts', 'Remittances'], $showOther ? ['Other'] : [], ['Closing balance']);
        $firstNum = count($lead);

        return ['title' => $title.' (grouped)', 'subtitle' => $this->subtitle($f), 'columns' => $cols,
                'numeric' => range($firstNum, count($cols) - 1), 'rows' => $rows];
    }

    public function detail(array $f, string $title): array
    {
        $totals = $this->totals($f);
        [$q, $dim] = $this->base($f);
        $byPatient = $f['by'] === 'patient';

        $lines = $q->whereBetween('j.journal_date', [$f['from'], $f['to']])->orderBy('j.journal_date')->orderBy('jl.id')
            ->get(['jl.insurance_company_id', 'jl.patient_id', 'jl.debit', 'jl.credit', 'jl.description', 'j.journal_no', 'j.journal_date', 'j.description as jdesc'])
            ->groupBy(fn ($l) => (int) $l->{$dim});

        $ids = collect(array_keys($totals))->merge($lines->keys())->unique()->values()->all();
        $insurerIds = $byPatient ? $lines->flatten()->pluck('insurance_company_id')->unique()->all() : $ids;
        $patientIds = $byPatient ? $ids : $lines->flatten()->pluck('patient_id')->unique()->all();
        $insurers = $this->insurerNames($insurerIds);
        $patients = $this->patients($patientIds);

        $label = fn ($id) => $byPatient ? trim(($patients[$id]->pno ?? '').' - '.($patients[$id]->pname ?? '')) : ($insurers[$id] ?? "#{$id}");
        usort($ids, fn ($a, $b) => mb_strtolower($label($a)) <=> mb_strtolower($label($b)));

        $rows = [];
        foreach ($ids as $id) {
            $opening = (float) ($totals[$id]->opening ?? 0);
            $group = $lines->get($id, collect());
            if (abs($opening) < 0.005 && $group->isEmpty()) {
                continue;
            }
            $rows[] = ['type' => 'section', 'label' => $label($id)];
            $rows[] = ['cells' => ['', '', '', 'Opening balance', '', '', $opening]];
            $balance = $opening; $dr = 0.0; $cr = 0.0;
            foreach ($group as $l) {
                $balance += $l->debit - $l->credit; $dr += $l->debit; $cr += $l->credit;
                $other = $byPatient ? ($insurers[$l->insurance_company_id] ?? '') : (isset($patients[$l->patient_id]) ? trim($patients[$l->patient_id]->pno.' '.$patients[$l->patient_id]->pname) : '');
                $rows[] = ['cells' => [Carbon::parse($l->journal_date)->format('d M Y'), $l->journal_no, $other, $l->description ?: $l->jdesc,
                                       $l->debit > 0 ? (float) $l->debit : '', $l->credit > 0 ? (float) $l->credit : '', $balance]];
            }
            $rows[] = ['type' => 'total', 'cells' => ['', '', '', 'Closing balance', $dr, $cr, $balance]];
        }

        return ['title' => $title.' (detailed)', 'subtitle' => $this->subtitle($f),
                'columns' => ['Date', 'Journal', $byPatient ? 'Insurance company' : 'Patient', 'Description', 'Debit (claimed)', 'Credit (received / discounted)', 'Balance'],
                'numeric' => [4, 5, 6], 'rows' => $rows];
    }
}
