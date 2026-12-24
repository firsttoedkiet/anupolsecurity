<?php

namespace App\Http\Controllers;

use App\Services\RoleAssignedUsersListService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;


class RoleController extends Controller
{

    public function index()
    {
        abort_unless(Gate::any(['manage role', 'create role', 'edit role']), 403);
        // $roleData = Role::where('parent_id', parentId())->whereNotIn('name', ['client', 'security guard'])->orderBy('id', 'desc')->get();
        $roleData = Role::where('parent_id', parentId())->orderBy('id', 'desc')->paginate(datatableListPerPage())->withQueryString();
            return view('role.index', compact('roleData'));
    }


    public function create()
    {
        abort_unless(Gate::any(['manage role', 'create role']), 403);
        $permissionList = new Collection();
        foreach (\Auth::user()->roles as $role) {
            $permissionList = $permissionList->merge($role->permissions);
        }
        $permissionList = $permissionList->unique('id')->values();
        return view('role.create', compact('permissionList'));
    }


    public function store(Request $request)
    {
        abort_unless(Gate::any(['manage role', 'create role']), 403);

        $validator = \Validator::make(
                $request->all(), [
                    'title' => 'required|unique:roles,name,null,id,parent_id,' . parentId(),
                    'user_permission' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->route('role.index')->with('error', $messages->first());
            }

            // กัน privilege escalation: มอบสิทธิ์ที่ได้เฉพาะสิทธิ์ที่ตัวเองมีอยู่จริง (TOR SYS-02)
            $assignableIds = \Auth::user()->getAllPermissions()->pluck('id');
            foreach ($request->user_permission as $permission) {
                if (! $assignableIds->contains((int) $permission)) {
                    abort(403, 'Cannot grant a permission you do not own.');
                }
            }

            $userRole = new Role();
            $userRole->name = $request->title;
            $userRole->parent_id = parentId();
            $userRole->save();
            foreach ($request->user_permission as $permission) {
                $result = Permission::find($permission);
                $userRole->givePermissionTo($result);
            }
            return redirect()->route('role.index')->with('success', __('Role successfully created.'));

    }


    public function show($id)
    {
        //
    }

    public function assignedUsers(string $id, RoleAssignedUsersListService $assignedUsersList): JsonResponse
    {
        abort_unless(Gate::any(['manage role', 'create role', 'edit role']), 403);

        try {
            $roleId = decrypt($id);
        } catch (\Throwable $e) {
            abort(404);
        }

        $role = Role::where('parent_id', parentId())->where('id', $roleId)->firstOrFail();
        $names = $assignedUsersList->orderedNamesForUserType((int) parentId(), $role->name);

        return response()->json([
            'role_name' => $role->name,
            'total' => count($names),
            'names' => $names,
        ]);
    }


    public function edit($id)
    {
        abort_unless(Gate::any(['manage role', 'edit role']), 403);

        try {
            $id = decrypt($id);
        } catch (\Throwable $e) {
            abort(404);
        }

        $role = Role::where('parent_id', parentId())->where('id', $id)->firstOrFail();
        $permissionList = new Collection();
        foreach (\Auth::user()->roles as $userRole) {
            $permissionList = $permissionList->merge($userRole->permissions);
        }
        $permissionList = $permissionList->unique('id')->values();

        $assignPermission = $role->permissions;
        $assignPermission = $assignPermission->pluck('id')->toArray();

        return view('role.edit', compact('role', 'permissionList', 'assignPermission'));
    }


    public function update(Request $request, $id)
    {
        abort_unless(Gate::any(['manage role', 'edit role']), 403);

        try {
            $id = decrypt($id);
        } catch (\Throwable $e) {
            abort(404);
        }

        $userRole = Role::where('parent_id', parentId())->where('id', $id)->firstOrFail();

        $assignableIds = \Auth::user()->getAllPermissions()->pluck('id');
        foreach ($request->user_permission as $permission) {
            if (! $assignableIds->contains((int) $permission)) {
                abort(403, 'Cannot grant a permission you do not own.');
            }
        }
            $validator = \Validator::make(
                $request->all(), [
                    'title' => 'required|unique:roles,name,' . $userRole->id . ',id,parent_id,' . parentId(),
                    'user_permission' => 'required',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();
                return redirect()->route('role.index')->with('error', $messages->first());
            }
            $permissionData = $request->except(['permissions']);
            $assignPermissions = $request->user_permission;
            $userRole->fill($permissionData)->save();

            $permissionList = Permission::all();
            foreach ($permissionList as $revokePermission) {
                $userRole->revokePermissionTo($revokePermission);
            }
            foreach ($assignPermissions as $assignPermission) {
                $assign = Permission::find($assignPermission);
                $userRole->givePermissionTo($assign);
            }
            return redirect()->route('role.index')->with('success', __('Role successfully updated.'));

    }


    public function destroy($id)
    {
        abort_unless(Gate::any(['manage role']), 403);

        try {
            $id = decrypt($id);
        } catch (\Throwable $e) {
            abort(404);
        }

        $userRole = Role::where('parent_id', parentId())->where('id', $id)->firstOrFail();
        if ($userRole->users()->exists()) {
            return redirect()->route('role.index')->with('error', 'ยังไม่มีสิทธิ์ลบ role ที่มีผู้ใช้งานอยู่');
        }
        $userRole->delete();
        return redirect()->route('role.index')->with('success', 'Role successfully deleted.');
    }

}
