<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Models\Role;
use App\Support\Perm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index()
    {
        return view('roles.index', ['roles' => Role::orderByDesc('is_admin')->orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:60|unique:roles,name', 'description' => 'nullable|string|max:255']);
        $role = Role::create($data + ['is_admin' => false, 'is_system' => false]);
        DB::table('role_permissions')->insert(array_map(fn ($k) => ['role_id' => $role->id, 'permission' => $k, 'allowed' => 0], array_keys(Perm::items())));
        LoginLog::record('role_changed', $r, null, "role {$role->name} created");

        return redirect()->route('roles.edit', $role)->with('status', 'Role created. Tick what it may use, then save.');
    }

    public function edit(Role $role)
    {
        $groups = collect(Perm::items())->map(fn ($d, $k) => $d + ['key' => $k])->groupBy('group');

        return view('roles.edit', ['role' => $role, 'groups' => $groups, 'map' => $role->permissionMap()]);
    }

    public function update(Request $r, Role $role)
    {
        if ($role->is_admin) return back()->withErrors('The Administrator role always has full access.');
        $data = $r->validate(['name' => 'required|string|max:60|unique:roles,name,'.$role->id, 'description' => 'nullable|string|max:255']);
        if ($role->is_system) $data['name'] = $role->name;
        $role->update($data);

        $ticked = array_keys((array) $r->input('perm', []));
        $rows = array_map(fn ($k) => ['role_id' => $role->id, 'permission' => $k, 'allowed' => in_array($k, $ticked, true) ? 1 : 0], array_keys(Perm::items()));
        DB::table('role_permissions')->upsert($rows, ['role_id', 'permission'], ['allowed']);
        Perm::forget();
        LoginLog::record('role_changed', $r, null, "permissions of {$role->name} saved (".count($ticked).' allowed)');

        return back()->with('status', "{$role->name} saved. Users see the change on their next page.");
    }

    public function destroy(Request $r, Role $role)
    {
        if ($role->is_system) return back()->withErrors('Predefined roles cannot be deleted.');
        if ($role->userCount()) return back()->withErrors('Move the users of this role to another role first.');
        $role->delete();
        LoginLog::record('role_changed', $r, null, "role {$role->name} deleted");

        return redirect()->route('roles.index')->with('status', 'Role deleted.');
    }
}
