<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\Employee;
use Illuminate\Http\Request;

class BankController extends Controller
{
    public function index()
    {
        return view('payroll.banks.index', [
            'rows' => Bank::withCount('branches')->orderBy('name')->get(),
            'staff' => Employee::selectRaw('bank_code, COUNT(*) n')->whereNotNull('bank_code')->groupBy('bank_code')->pluck('n', 'bank_code'),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['code' => 'required|string|max:10|unique:banks,code', 'name' => 'required|string|max:120']);
        Bank::create(['code' => trim($d['code']), 'name' => trim($d['name']), 'is_active' => true]);

        return back()->with('status', 'Bank added.');
    }

    public function show(Bank $bank)
    {
        return view('payroll.banks.show', ['bank' => $bank, 'branches' => $bank->branches,
            'staff' => Employee::selectRaw('branch_code, COUNT(*) n')->where('bank_code', $bank->code)->groupBy('branch_code')->pluck('n', 'branch_code')]);
    }

    public function update(Request $r, Bank $bank)
    {
        $d = $r->validate(['code' => 'required|string|max:10|unique:banks,code,'.$bank->id, 'name' => 'required|string|max:120']);
        $oldCode = $bank->code;
        $bank->update(['code' => trim($d['code']), 'name' => trim($d['name']), 'is_active' => $r->boolean('is_active')]);
        // staff records keep a copy of the bank code and name, so they follow the edit
        Employee::where('bank_code', $oldCode)->update(['bank_code' => $bank->code, 'bank_name' => $bank->name]);

        return back()->with('status', 'Saved.');
    }

    public function destroy(Bank $bank)
    {
        if (Employee::where('bank_code', $bank->code)->exists()) return back()->withErrors('Staff are paid through this bank. Move them first, or untick Active to hide it.');
        $bank->branches()->delete();
        $bank->delete();

        return back()->with('status', 'Bank deleted.');
    }

    public function branchStore(Request $r, Bank $bank)
    {
        $d = $r->validate(['code' => 'required|string|max:10', 'name' => 'nullable|string|max:120']);
        if ($bank->branches()->where('code', trim($d['code']))->exists()) return back()->withErrors('That branch code already exists for '.$bank->name.'.')->withInput();
        $bank->branches()->create(['code' => trim($d['code']), 'name' => trim((string) ($d['name'] ?? '')) ?: null, 'is_active' => true]);

        return back()->with('status', 'Branch added.');
    }

    public function branchUpdate(Request $r, Bank $bank, BankBranch $branch)
    {
        abort_unless($branch->bank_id === $bank->id, 404);
        $d = $r->validate(['code' => 'required|string|max:10', 'name' => 'nullable|string|max:120']);
        if ($bank->branches()->where('code', trim($d['code']))->where('id', '!=', $branch->id)->exists()) return back()->withErrors('That branch code already exists for '.$bank->name.'.');
        $old = $branch->code;
        $branch->update(['code' => trim($d['code']), 'name' => trim((string) ($d['name'] ?? '')) ?: null, 'is_active' => $r->boolean('is_active')]);
        Employee::where('bank_code', $bank->code)->where('branch_code', $old)->update(['branch_code' => $branch->code]);

        return back()->with('status', 'Saved.');
    }

    public function branchDestroy(Bank $bank, BankBranch $branch)
    {
        abort_unless($branch->bank_id === $bank->id, 404);
        if (Employee::where('bank_code', $bank->code)->where('branch_code', $branch->code)->exists()) return back()->withErrors('Staff use this branch. Move them first, or untick Active to hide it.');
        $branch->delete();

        return back()->with('status', 'Branch deleted.');
    }
}
