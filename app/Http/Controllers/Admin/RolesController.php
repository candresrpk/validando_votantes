<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Roles\RoleStoreRequest;
use App\Http\Requests\Admin\Roles\RoleUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/roles/Index',[
            'roles' => Role::all()
        ]);
    }

    public function create()
    {
        $permissions = Permission::all();
        return Inertia::render('admin/roles/Create',[
            'permissions' => $permissions
        ]);
    }

    public function store(RoleStoreRequest $request): RedirectResponse        
    {   
        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'web'
        ]);

        $role->syncPermissions($request->permissions);

        return to_route('admin.roles.index');
    }

    public function edit(Role $role)
    {
        $permissions = Permission::all();
        $role->load('permissions');
        return Inertia::render('admin/roles/Edit',[
            'permissions' => $permissions,
            'role' => $role
        ]);
    }

    public function update(RoleUpdateRequest $request, Role $role): RedirectResponse        
    {   
        $role->update([
            'name' => $request->name,
        ]);

        $role->syncPermissions($request->permissions);

        return to_route('admin.roles.edit',$role);
    }

    public function delete(Role $role): RedirectResponse        
    {   
        $role->delete();

        return to_route('admin.roles.index');
    }
}
