<?php

namespace App\Http\Controllers;

use App\Models\Insurance;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InsuranceController extends Controller
{
    public function index(Request $request)
    {
        $rows = Insurance::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('iname', 'like', "%{$s}%")->orWhere('icode', 'like', "%{$s}%")))
            ->orderBy('iname')->paginate(25)->withQueryString();

        return view('insurances.index', compact('rows'));
    }

    private function rules($id = null): array
    {
        return [
            'icode' => ['nullable', 'max:30', Rule::unique('insurances', 'icode')->ignore($id)],
            'iname' => ['required', 'max:50'],
        ];
    }

    public function store(Request $request)
    {
        Insurance::create($request->validate($this->rules()) + ['status' => 1]);

        return back()->with('status', 'Insurance company added.');
    }

    public function update(Request $request, int $id)
    {
        $insurance = Insurance::findOrFail($id);
        $insurance->update($request->validate($this->rules($id)) + ['status' => $request->boolean('status') ? 1 : 0]);

        return back()->with('status', 'Insurance company updated.');
    }
}
