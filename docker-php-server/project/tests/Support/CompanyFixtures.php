<?php

namespace Tests\Support;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\GeneralSetting;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * บริษัทจำลองที่เหมือนข้อมูลจริง: parent_id ของเจ้าของชี้ไปที่ผู้ดูแลแพลตฟอร์ม (id 1)
 * ส่วนบัญชีลูกน้องและข้อมูลของบริษัทใช้ id ของเจ้าของ
 */
trait CompanyFixtures
{
    /** @param list<string> $permissions */
    private function makeOwner(string $name, array $permissions = []): User
    {
        $owner = $this->makeAccount($name, 'owner', 1);
        $owner->assignRole('owner');
        $this->allow($owner, $permissions);

        return $owner;
    }

    private function makeAccount(string $name, string $type, int $parentId): User
    {
        return User::forceCreate([
            'name' => $name, 'email' => uniqid('acct-') . '@example.test', 'password' => bcrypt('secret'),
            'type' => $type, 'parent_id' => $parentId, 'lang' => 'thai', 'is_active' => 1,
            'phone_number' => '0800000000', 'email_verified_at' => now(),
        ]);
    }

    /** @param list<string> $permissions */
    private function allow(User $user, array $permissions): void
    {
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }
        $this->app[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    private function makeClient(User $owner, string $name): User
    {
        $account = $this->makeAccount($name, 'client', (int) $owner->id);
        $client = Client::forceCreate(['user_id' => $account->id, 'parent_id' => $owner->id, 'client_id' => 1, 'address' => 'กรุงเทพฯ']);
        ClientLocation::forceCreate(['client_id' => $client->id, 'parent_id' => $owner->id, 'site_name' => 'ไซต์ ' . $name]);

        return $account;
    }

    /** @param array<string, mixed> $values */
    private function setCatalogs(int $parentId, array $values): void
    {
        $setting = GeneralSetting::query()->where('parent_id', $parentId)->first() ?? new GeneralSetting();
        $setting->forceFill(['parent_id' => $parentId] + array_map(
            static fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE),
            $values
        ))->save();
    }
}
