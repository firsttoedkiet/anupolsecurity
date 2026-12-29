<?php

namespace App\Http\Controllers;

use App\Services\RoleAssignedUsersListService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;


class RoleController extends Controller
{
    /** ซ่อนปุ่มบนหน้าจออย่างเดียวไม่พอ ต้องกั้นที่เซิร์ฟเวอร์ด้วย (WH-08) */
    private const ABILITIES = [
        'index' => ['manage role', 'create role', 'edit role', 'delete role'],
        'create' => ['create role'],
        'store' => ['create role'],
        'edit' => ['edit role'],
        'update' => ['edit role'],
        'destroy' => ['delete role'],
    ];

    public function __construct()
    {
        $this->middleware(function (Request $request, \Closure $next) {
            $abilities = self::ABILITIES[$request->route()->getActionMethod()] ?? null;
            if ($abilities !== null && !Gate::any($abilities)) {
                return redirect()->back()->with('error', __('Permission Denied.'));
            }

            return $next($request);
        });
    }

    /** สิทธิ์ที่ผู้ใช้คนนี้มอบต่อได้ คือสิทธิ์ของบทบาทตนเองเท่านั้น */
    private function grantablePermissions(): Collection
    {
        $permissions = new Collection();
        foreach (\Auth::user()->roles as $role) {
            $permissions = $permissions->merge($role->permissions);
        }

        return $permissions->unique('id')->values();
    }

    private function ownRole(string $encryptedId): Role
    {
        try {
            $id = decrypt($encryptedId);
        } catch (\Throwable $e) {
            abort(404);
        }

        return Role::where('parent_id', parentId())->where('id', $id)->firstOrFail();
    }


    public function index()
    {
        // $roleData = Role::where('parent_id', parentId())->whereNotIn('name', ['client', 'security guard'])->orderBy('id', 'desc')->get();
        $roleData = Role::where('parent_id', parentId())->orderBy('id', 'desc')->paginate(datatableListPerPage())->withQueryString();
            return view('role.index', compact('roleData'));
    }


    public function create()
    {
        $permissionList = $this->grantablePermissions();

        return view('role.create', compact('permissionList'));
    }


    public function store(Request $request)
    {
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

            $userRole = new Role();
            $userRole->name = $request->title;
            $userRole->parent_id = parentId();
            $userRole->save();
            $userRole->syncPermissions($this->grantablePermissions()->whereIn('id', (array) $request->user_permission));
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
        $role = $this->ownRole($id);
        $permissionList = $this->grantablePermissions();

        $assignPermission = $role->permissions;
        $assignPermission = $assignPermission->pluck('id')->toArray();

        return view('role.edit', compact('role', 'permissionList', 'assignPermission'));
    }


    public function update(Request $request, $id)
    {
            $userRole = $this->ownRole($id);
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
            // สิทธิ์ที่ผู้แก้ไขมองไม่เห็นในฟอร์มต้องคงไว้ตามเดิม
            $grantable = $this->grantablePermissions();
            $userRole->syncPermissions(
                $userRole->permissions->whereNotIn('id', $grantable->pluck('id'))
                    ->merge($grantable->whereIn('id', (array) $request->user_permission))
            );
            return redirect()->route('role.index')->with('success', __('Role successfully updated.'));

    }


    public function destroy($id)
    {
            $userRole = $this->ownRole($id);
            if ($userRole->users()->exists()) {
                return redirect()->route('role.index')->with('error', 'ยังไม่มีสิทธิ์ลบ role ที่มีผู้ใช้งานอยู่');
            }
            $userRole->delete();
            return redirect()->route('role.index')->with('success', 'Role successfully deleted.');
    }

}
