<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index()
    {
        return Inertia::render('admin/permissions/Index',[
            'permissions' => Permission::orderBy('id','DESC')->paginate(10)
        ]);
    }

    public function store(Request $request): RedirectResponse        
    {   
        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name',
        ],[
            'name.unique' => 'Ya existe un permiso con este nombre.',
        ]);

        Permission::create([
            'name' => $request->name,
        ]);

        return to_route('admin.permissions.index');
    }

    public function update(Request $request, Permission $permission)        
    {   
        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name,'.$permission->id,
        ],[
            'name.unique' => 'Ya existe un permiso con este nombre.',
        ]);

        $permission->update([
            'name' => $request->name,
        ]);
    }

    public function delete(Permission $permission)        
    {   
        $permission->delete();
    }
}
