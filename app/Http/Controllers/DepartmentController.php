<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index()
    {
        return view('payroll.departments', ['rows' => Department::withCount('employees')->orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120|unique:departments,name']);
        Department::create(['name' => trim($d['name']), 'is_active' => true]);

        return back()->with('status', 'Department added.');
    }

    public function update(Request $r, Department $department)
    {
        $d = $r->validate(['name' => 'required|string|max:120|unique:departments,name,'.$department->id]);
        $department->update(['name' => trim($d['name']), 'is_active' => $r->boolean('is_active')]);

        return back()->with('status', 'Saved.');
    }

    public function destroy(Department $department)
    {
        if ($department->employees()->exists()) return back()->withErrors('Staff belong to this department. Move them first, or untick Active to hide it.');
        $department->delete();

        return back()->with('status', 'Department deleted.');
    }
}
