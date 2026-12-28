<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    /**
     * การสร้าง/ลบ permission definitions เป็นงานระดับแพลตฟอร์ม (ข้ามทุก tenant)
     * จึงจำกัดเฉพาะ super admin เท่านั้น — TOR SYS-02
     */
    private function authorizeSuperAdmin(): void
    {
        abort_unless(\Auth::check() && \Auth::user()->type === 'super admin', 403);
    }

    public function index()
    {
        $this->authorizeSuperAdmin();
        $permissionData = Permission::orderBy('id')->paginate(datatableListPerPage())->withQueryString();

        return view('user_permission.index', compact('permissionData'));
    }


    public function create()
    {
        $this->authorizeSuperAdmin();
        $userRoles = Role::get()->pluck('name', 'id');
        return view('user_permission.create', compact('userRoles'));
    }


    public function store(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validator = \Validator::make(
            $request->all(), [
                'title' => 'required',
            ]
        );
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();
            return redirect()->back()->with('error', $messages->first());
        }
        $permissions=explode(',',$request->title);
        foreach ($permissions as $permission){
            $userPermission = new Permission();
            $userPermission->name = $permission;
            $userPermission->save();
            if (!empty($request->user_roles)) {
                foreach ($request->user_roles as $userRole) {
                    $role = Role::find($userRole);
                    $permissionArr = Permission::where('name', $permission)->first();
                    $role->givePermissionTo($permissionArr);
                }
            }
        }
        return redirect()->back()->with('success', 'Permission successfully created.');
    }


    public function destroy($id)
    {
        $this->authorizeSuperAdmin();
        $permission = Permission::find($id);
        if (! $permission) {
            return redirect()->back()->with('error', 'Permission not found.');
        }
        $permission->delete();
        return redirect()->back()->with('success', 'Permission successfully deleted.');
    }
}
