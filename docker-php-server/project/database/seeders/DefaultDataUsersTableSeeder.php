<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Route;

class DefaultDataUsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $currentRouteName = Route::currentRouteName();
        if ($currentRouteName != 'LaravelUpdater::database') {


            // Default All Permission
            $allPermission = [
                [
                    'name' => 'manage user',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'create user',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit user',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete user',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'show user',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage role',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'create role',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit role',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete role',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage contact',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'create contact',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit contact',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete contact',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage note',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'create note',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit note',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete note',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage logged history',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete logged history',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage pricing packages',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'create pricing packages',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit pricing packages',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete pricing packages',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'buy pricing packages',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage pricing transation',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage coupon',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'create coupon',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit coupon',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete coupon',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage coupon history',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete coupon history',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage account settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage password settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage general settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage company settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage email settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage payment settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage seo settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage google recaptcha settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage notification',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit notification',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage FAQ',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'create FAQ',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit FAQ',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete FAQ',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage Page',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'create Page',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit Page',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'delete Page',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'show Page',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage home page',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit home page',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage footer',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'edit footer',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage 2FA settings',
                    'guard_name' => 'web',
                ],
                [
                    'name' => 'manage auth page',
                    'guard_name' => 'web',
                ],


                [
                    'name' => 'manage guard',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create guard',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit guard',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete guard',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'show guard',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage guard type',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create guard type',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit guard type',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete guard type',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage parameter zone',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create parameter zone',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit parameter zone',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete parameter zone',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create guard training',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit guard training',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete guard training',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create guard arms',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit guard arms',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete guard arms',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create guard availability',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete guard availability',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage client',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create client',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit client',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'show client',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete client',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage incident',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create incident',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit incident',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'show incident',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete incident',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage duty type',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create duty type',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit duty type',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete duty type',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage assessment form',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create assessment form',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit assessment form',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete assessment form',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage satisfaction assessment form',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create satisfaction assessment form',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit satisfaction assessment form',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete satisfaction assessment form',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage satisfaction assessment',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create satisfaction assessment',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit satisfaction assessment',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete satisfaction assessment',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage performance assessment',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create performance assessment',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit performance assessment',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete performance assessment',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage employer meeting report',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create employer meeting report',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit employer meeting report',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete employer meeting report',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage daily incident report',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create daily incident report',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit daily incident report',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete daily incident report',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage third party record',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create third party record',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit third party record',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete third party record',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage measure risk level',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create measure risk level',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit measure risk level',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete measure risk level',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage pnd3',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage duty time',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create duty time',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit duty time',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete duty time',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'show duty time',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage scheduling',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create scheduling',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit scheduling',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete scheduling',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'show scheduling',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage leave',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create leave',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit leave',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete leave',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage expense',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create expense',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete expense',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit expense',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage stock',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create stock',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit stock',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete stock',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage stock category',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create stock category',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit stock category',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete stock category',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage warehouse',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create warehouse',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit warehouse',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete warehouse',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage stock movement',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create stock movement',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage stock requisition',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create stock requisition',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit stock requisition',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete stock requisition',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'approve stock requisition',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'disburse stock requisition',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage purchase request',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create purchase request',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit purchase request',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete purchase request',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage purchase order',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create purchase order',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit purchase order',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete purchase order',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage goods receipt',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create goods receipt',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit goods receipt',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete goods receipt',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'manage attendance',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'create attendance',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'edit attendance',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'show attendance',
                    'guard_name' => 'web'
                ],
                [
                    'name' => 'delete attendance',
                    'guard_name' => 'web'
                ],


            ];
            foreach ($allPermission as $p) {
                Permission::firstOrCreate(
                    ['name' => $p['name'], 'guard_name' => $p['guard_name'] ?? 'web'],
                    array_merge($p, ['created_at' => now(), 'updated_at' => now()])
                );
            }

            // Default Super Admin Role
            $superAdminRoleData =  [
                'name' => 'super admin',
                'parent_id' => 0,
            ];
            $systemSuperAdminRole = Role::create($superAdminRoleData);
            $systemSuperAdminPermission = [
                ['name' => 'manage user'],
                ['name' => 'create user'],
                ['name' => 'edit user'],
                ['name' => 'delete user'],
                ['name' => 'show user'],
                ['name' => 'manage contact'],
                ['name' => 'create contact'],
                ['name' => 'edit contact'],
                ['name' => 'delete contact'],
                ['name' => 'manage note'],
                ['name' => 'create note'],
                ['name' => 'edit note'],
                ['name' => 'delete note'],
                ['name' => 'manage pricing packages'],
                ['name' => 'create pricing packages'],
                ['name' => 'edit pricing packages'],
                ['name' => 'delete pricing packages'],
                ['name' => 'manage pricing transation'],
                ['name' => 'manage coupon'],
                ['name' => 'create coupon'],
                ['name' => 'edit coupon'],
                ['name' => 'delete coupon'],
                ['name' => 'manage coupon history'],
                ['name' => 'delete coupon history'],
                ['name' => 'manage account settings'],
                ['name' => 'manage password settings'],
                ['name' => 'manage general settings'],
                ['name' => 'manage email settings'],
                ['name' => 'manage payment settings'],
                ['name' => 'manage seo settings'],
                ['name' => 'manage google recaptcha settings'],
                ['name' => 'manage FAQ'],
                ['name' => 'create FAQ'],
                ['name' => 'edit FAQ'],
                ['name' => 'delete FAQ'],
                ['name' => 'manage Page'],
                ['name' => 'create Page'],
                ['name' => 'edit Page'],
                ['name' => 'delete Page'],
                ['name' => 'show Page'],
                ['name' => 'manage home page'],
                ['name' => 'edit home page'],
                ['name' => 'manage footer'],
                ['name' => 'edit footer'],
                ['name' => 'manage 2FA settings'],
                ['name' => 'manage auth page'],


            ];
            foreach ($systemSuperAdminPermission as $prePerm) {
                Permission::firstOrCreate(['name' => $prePerm['name'], 'guard_name' => 'web']);
            }
            $systemSuperAdminRole->givePermissionTo($systemSuperAdminPermission);
            // Default Super Admin
            $superAdminData =     [
                'name' => 'Super Admin',
                'email' => 'superadmin@gmail.com',
                'password' => Hash::make('123456'),
                'type' => 'super admin',
                'lang' => 'english',
                'email_verified_at' => now(),
                'profile' => 'avatar.jpg',
            ];
            $systemSuperAdmin = User::create($superAdminData);
            $systemSuperAdmin->assignRole($systemSuperAdminRole);
            HomePageSection();
            CustomPage();
            authPage($systemSuperAdmin->id);
            DefaultBankTransferPayment();

            // Default Owner Role
            $ownerRoleData = [
                'name' => 'owner',
                'parent_id' => $systemSuperAdmin->id,
            ];
            $systemOwnerRole = Role::create($ownerRoleData);

            // Default Owner All Permissions
            $systemOwnerPermission = [
                ['name' => 'manage user'],
                ['name' => 'create user'],
                ['name' => 'edit user'],
                ['name' => 'delete user'],
                ['name' => 'manage role'],
                ['name' => 'create role'],
                ['name' => 'edit role'],
                ['name' => 'delete role'],
                ['name' => 'manage contact'],
                ['name' => 'create contact'],
                ['name' => 'edit contact'],
                ['name' => 'delete contact'],
                ['name' => 'manage note'],
                ['name' => 'create note'],
                ['name' => 'edit note'],
                ['name' => 'delete note'],
                ['name' => 'manage logged history'],
                ['name' => 'delete logged history'],
                ['name' => 'manage pricing packages'],
                ['name' => 'buy pricing packages'],
                ['name' => 'manage pricing transation'],
                ['name' => 'manage account settings'],
                ['name' => 'manage password settings'],
                ['name' => 'manage general settings'],
                ['name' => 'manage company settings'],
                ['name' => 'manage email settings'],
                ['name' => 'manage notification'],
                ['name' => 'edit notification'],
                ['name' => 'manage 2FA settings'],

                ['name' => 'manage guard'],
                ['name' => 'create guard'],
                ['name' => 'edit guard'],
                ['name' => 'delete guard'],
                ['name' => 'show guard'],
                ['name' => 'manage guard type'],
                ['name' => 'create guard type'],
                ['name' => 'edit guard type'],
                ['name' => 'delete guard type'],
                ['name' => 'manage parameter zone'],
                ['name' => 'create parameter zone'],
                ['name' => 'edit parameter zone'],
                ['name' => 'delete parameter zone'],
                ['name' => 'create guard training'],
                ['name' => 'edit guard training'],
                ['name' => 'delete guard training'],
                ['name' => 'create guard arms'],
                ['name' => 'edit guard arms'],
                ['name' => 'delete guard arms'],
                ['name' => 'create guard availability'],
                ['name' => 'delete guard availability'],
                ['name' => 'manage client'],
                ['name' => 'create client'],
                ['name' => 'edit client'],
                ['name' => 'show client'],
                ['name' => 'delete client'],
                ['name' => 'manage incident'],
                ['name' => 'create incident'],
                ['name' => 'edit incident'],
                ['name' => 'show incident'],
                ['name' => 'delete incident'],
                ['name' => 'manage duty type'],
                ['name' => 'create duty type'],
                ['name' => 'edit duty type'],
                ['name' => 'delete duty type'],
                ['name' => 'manage assessment form'],
                ['name' => 'create assessment form'],
                ['name' => 'edit assessment form'],
                ['name' => 'delete assessment form'],
                ['name' => 'manage satisfaction assessment form'],
                ['name' => 'create satisfaction assessment form'],
                ['name' => 'edit satisfaction assessment form'],
                ['name' => 'delete satisfaction assessment form'],
                ['name' => 'manage satisfaction assessment'],
                ['name' => 'create satisfaction assessment'],
                ['name' => 'edit satisfaction assessment'],
                ['name' => 'delete satisfaction assessment'],
                ['name' => 'manage performance assessment'],
                ['name' => 'create performance assessment'],
                ['name' => 'edit performance assessment'],
                ['name' => 'delete performance assessment'],
                ['name' => 'manage employer meeting report'],
                ['name' => 'create employer meeting report'],
                ['name' => 'edit employer meeting report'],
                ['name' => 'delete employer meeting report'],
                ['name' => 'manage daily incident report'],
                ['name' => 'create daily incident report'],
                ['name' => 'edit daily incident report'],
                ['name' => 'delete daily incident report'],
                ['name' => 'manage third party record'],
                ['name' => 'create third party record'],
                ['name' => 'edit third party record'],
                ['name' => 'delete third party record'],
                ['name' => 'manage measure risk level'],
                ['name' => 'create measure risk level'],
                ['name' => 'edit measure risk level'],
                ['name' => 'delete measure risk level'],
                ['name' => 'manage pnd3'],
                ['name' => 'manage duty time'],
                ['name' => 'create duty time'],
                ['name' => 'edit duty time'],
                ['name' => 'delete duty time'],
                ['name' => 'show duty time'],
                ['name' => 'manage scheduling'],
                ['name' => 'create scheduling'],
                ['name' => 'edit scheduling'],
                ['name' => 'delete scheduling'],
                ['name' => 'show scheduling'],
                ['name' => 'manage leave'],
                ['name' => 'create leave'],
                ['name' => 'edit leave'],
                ['name' => 'delete leave'],
                ['name' => 'manage expense'],
                ['name' => 'create expense'],
                ['name' => 'delete expense'],
                ['name' => 'edit expense'],
                ['name' => 'manage stock'],
                ['name' => 'create stock'],
                ['name' => 'edit stock'],
                ['name' => 'delete stock'],
                ['name' => 'manage stock category'],
                ['name' => 'create stock category'],
                ['name' => 'edit stock category'],
                ['name' => 'delete stock category'],
                ['name' => 'manage warehouse'],
                ['name' => 'create warehouse'],
                ['name' => 'edit warehouse'],
                ['name' => 'delete warehouse'],
                ['name' => 'manage stock movement'],
                ['name' => 'create stock movement'],
                ['name' => 'manage stock requisition'],
                ['name' => 'create stock requisition'],
                ['name' => 'edit stock requisition'],
                ['name' => 'delete stock requisition'],
                ['name' => 'approve stock requisition'],
                ['name' => 'disburse stock requisition'],
                ['name' => 'manage purchase request'],
                ['name' => 'create purchase request'],
                ['name' => 'edit purchase request'],
                ['name' => 'delete purchase request'],
                ['name' => 'manage purchase order'],
                ['name' => 'create purchase order'],
                ['name' => 'edit purchase order'],
                ['name' => 'delete purchase order'],
                ['name' => 'manage goods receipt'],
                ['name' => 'create goods receipt'],
                ['name' => 'edit goods receipt'],
                ['name' => 'delete goods receipt'],
                ['name' => 'manage attendance'],
                ['name' => 'create attendance'],
                ['name' => 'edit attendance'],
                ['name' => 'show attendance'],
                ['name' => 'delete attendance'],
                ['name' => 'show attendance missing checkin'],
                ['name' => 'show attendance late absent report'],
            ];
            foreach ($systemOwnerPermission as $prePerm) {
                Permission::firstOrCreate(['name' => $prePerm['name'], 'guard_name' => 'web']);
            }
            $systemOwnerRole->givePermissionTo($systemOwnerPermission);

            // Default Owner Create
            $ownerData =    [
                'name' => 'Owner',
                'email' => 'owner@gmail.com',
                'password' => Hash::make('123456'),
                'type' => 'owner',
                'lang' => 'english',
                'email_verified_at' => now(),
                'profile' => 'avatar.jpg',
                'subscription' => 1,
                'subscription_expire_date' => Carbon::now()->addMonths(1)->isoFormat('YYYY-MM-DD'),
                'parent_id' => $systemSuperAdmin->id,
            ];
            $systemOwner = User::create($ownerData);
            // Default Template Assign
            defaultTemplate($systemOwner->id);
            // Default Owner Role Assign
            $systemOwner->assignRole($systemOwnerRole);


            // Default Owner Role
            $managerRoleData =  [
                'name' => 'manager',
                'parent_id' => $systemOwner->id,
            ];
            $systemManagerRole = Role::create($managerRoleData);
            // Default Manager All Permissions
            $systemManagerPermission = [
                ['name' => 'manage user'],
                ['name' => 'create user'],
                ['name' => 'edit user'],
                ['name' => 'delete user'],
                ['name' => 'manage contact'],
                ['name' => 'create contact'],
                ['name' => 'edit contact'],
                ['name' => 'delete contact'],
                ['name' => 'manage note'],
                ['name' => 'create note'],
                ['name' => 'edit note'],
                ['name' => 'delete note'],
                ['name' => 'manage 2FA settings'],

                ['name' => 'manage guard'],
                ['name' => 'create guard'],
                ['name' => 'edit guard'],
                ['name' => 'delete guard'],
                ['name' => 'show guard'],
                ['name' => 'manage guard type'],
                ['name' => 'create guard type'],
                ['name' => 'edit guard type'],
                ['name' => 'delete guard type'],
                ['name' => 'manage parameter zone'],
                ['name' => 'create parameter zone'],
                ['name' => 'edit parameter zone'],
                ['name' => 'delete parameter zone'],
                ['name' => 'create guard training'],
                ['name' => 'edit guard training'],
                ['name' => 'delete guard training'],
                ['name' => 'create guard arms'],
                ['name' => 'edit guard arms'],
                ['name' => 'delete guard arms'],
                ['name' => 'create guard availability'],
                ['name' => 'delete guard availability'],
                ['name' => 'manage client'],
                ['name' => 'create client'],
                ['name' => 'edit client'],
                ['name' => 'show client'],
                ['name' => 'delete client'],
                ['name' => 'manage incident'],
                ['name' => 'create incident'],
                ['name' => 'edit incident'],
                ['name' => 'show incident'],
                ['name' => 'delete incident'],
                ['name' => 'manage duty type'],
                ['name' => 'create duty type'],
                ['name' => 'edit duty type'],
                ['name' => 'delete duty type'],
                ['name' => 'manage assessment form'],
                ['name' => 'create assessment form'],
                ['name' => 'edit assessment form'],
                ['name' => 'delete assessment form'],
                ['name' => 'manage satisfaction assessment form'],
                ['name' => 'create satisfaction assessment form'],
                ['name' => 'edit satisfaction assessment form'],
                ['name' => 'delete satisfaction assessment form'],
                ['name' => 'manage satisfaction assessment'],
                ['name' => 'create satisfaction assessment'],
                ['name' => 'edit satisfaction assessment'],
                ['name' => 'delete satisfaction assessment'],
                ['name' => 'manage performance assessment'],
                ['name' => 'create performance assessment'],
                ['name' => 'edit performance assessment'],
                ['name' => 'delete performance assessment'],
                ['name' => 'manage employer meeting report'],
                ['name' => 'create employer meeting report'],
                ['name' => 'edit employer meeting report'],
                ['name' => 'delete employer meeting report'],
                ['name' => 'manage daily incident report'],
                ['name' => 'create daily incident report'],
                ['name' => 'edit daily incident report'],
                ['name' => 'delete daily incident report'],
                ['name' => 'manage third party record'],
                ['name' => 'create third party record'],
                ['name' => 'edit third party record'],
                ['name' => 'delete third party record'],
                ['name' => 'manage measure risk level'],
                ['name' => 'create measure risk level'],
                ['name' => 'edit measure risk level'],
                ['name' => 'delete measure risk level'],
                ['name' => 'manage pnd3'],
                ['name' => 'manage duty time'],
                ['name' => 'create duty time'],
                ['name' => 'edit duty time'],
                ['name' => 'delete duty time'],
                ['name' => 'show duty time'],
                ['name' => 'manage scheduling'],
                ['name' => 'create scheduling'],
                ['name' => 'edit scheduling'],
                ['name' => 'delete scheduling'],
                ['name' => 'show scheduling'],
                ['name' => 'manage leave'],
                ['name' => 'create leave'],
                ['name' => 'edit leave'],
                ['name' => 'delete leave'],
                ['name' => 'manage expense'],
                ['name' => 'create expense'],
                ['name' => 'delete expense'],
                ['name' => 'edit expense'],
                ['name' => 'manage stock'],
                ['name' => 'create stock'],
                ['name' => 'edit stock'],
                ['name' => 'delete stock'],
                ['name' => 'manage stock category'],
                ['name' => 'create stock category'],
                ['name' => 'edit stock category'],
                ['name' => 'delete stock category'],
                ['name' => 'manage warehouse'],
                ['name' => 'create warehouse'],
                ['name' => 'edit warehouse'],
                ['name' => 'delete warehouse'],
                ['name' => 'manage stock movement'],
                ['name' => 'create stock movement'],
                ['name' => 'manage stock requisition'],
                ['name' => 'create stock requisition'],
                ['name' => 'edit stock requisition'],
                ['name' => 'delete stock requisition'],
                ['name' => 'approve stock requisition'],
                ['name' => 'disburse stock requisition'],
                ['name' => 'manage purchase request'],
                ['name' => 'create purchase request'],
                ['name' => 'edit purchase request'],
                ['name' => 'delete purchase request'],
                ['name' => 'manage purchase order'],
                ['name' => 'create purchase order'],
                ['name' => 'edit purchase order'],
                ['name' => 'delete purchase order'],
                ['name' => 'manage goods receipt'],
                ['name' => 'create goods receipt'],
                ['name' => 'edit goods receipt'],
                ['name' => 'delete goods receipt'],
                ['name' => 'manage attendance'],
                ['name' => 'create attendance'],
                ['name' => 'edit attendance'],
                ['name' => 'show attendance'],
                ['name' => 'delete attendance'],
                ['name' => 'show attendance missing checkin'],
                ['name' => 'show attendance late absent report'],
            ];
            foreach ($systemManagerPermission as $prePerm) {
                Permission::firstOrCreate(['name' => $prePerm['name'], 'guard_name' => 'web']);
            }
            $systemManagerRole->givePermissionTo($systemManagerPermission);

            // Default Manager Create
            $managerData =   [
                'name' => 'Manager',
                'email' => 'manager@gmail.com',
                'password' => Hash::make('123456'),
                'type' => 'manager',
                'lang' => 'english',
                'email_verified_at' => now(),
                'profile' => 'avatar.jpg',
                'subscription' => 0,
                'parent_id' => $systemOwner->id,
            ];
            $systemManager = User::create($managerData);
            // Default Manager Role Assign
            $systemManager->assignRole($systemManagerRole);
            defaultClientCreate($systemOwner->id);
            defaultGuardCreate($systemOwner->id);


            // Subscription default data
            $subscriptionData = [
                'title' => 'Basic',
                'package_amount' => 0,
                'interval' => 'Monthly',
                'user_limit' => 10,
                'guard_limit' => 10,
                'client_limit' => 10,
                'enabled_logged_history' => 1,
            ];
            \App\Models\Subscription::create($subscriptionData);

            NewPermission();
        } else {
            NewPermission();
        }
    }
}
