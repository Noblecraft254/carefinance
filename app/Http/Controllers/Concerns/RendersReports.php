<?php

namespace App\Http\Controllers\Concerns;

use App\Support\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait RendersReports
{
    /** A report is only built once the person presses Show, Print preview or Export. */
    protected function shouldRun(Request $request): bool
    {
        return $request->hasAny(['run', 'print', 'export']);
    }

    protected function respond(Request $request, string $title, ?array $report, string $formView, array $formData = [])
    {
        if ($report && $request->boolean('export')) {
            return Report::xlsx($report, Str::slug($title).'-'.now()->format('Ymd'));
        }
        if ($report && $request->boolean('print')) {
            return view('reports.print', compact('report'));
        }

        return view('reports.screen', compact('title', 'report', 'formView', 'formData'));
    }

    protected function dateRange(Request $request, ?string $defaultFrom = null): array
    {
        return [
            $request->input('from', $defaultFrom ?: now()->startOfMonth()->toDateString()),
            $request->input('to', now()->toDateString()),
        ];
    }

    protected function fmtDate($d): string
    {
        return \Illuminate\Support\Carbon::parse($d)->format('d M Y');
    }
}
