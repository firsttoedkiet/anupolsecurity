#!/bin/bash
# Restore play accounts + full permissions after importing a fresh DB dump into anupol_demo_shots.
# Usage: bash tools/play-account-restore.sh   (from repo root, needs anupol-shots-app + anupol-test-db up)
# Idempotent: safe to re-run; fixes dumps that lost accounts, lost roles table rows, or missing permission names.
set -e
cd "$(dirname "$0")/.."

PERMS_SQL="$(dirname "$0")/perms-play-accounts.sql"
[ -f "$PERMS_SQL" ] || PERMS_SQL=/tmp/anupol-shots/perms.sql

echo "[1/4] import missing permission names (from tools/perms-play-accounts.sql)..."
if [ -f "$PERMS_SQL" ]; then
  docker exec -i anupol-test-db mysql -uroot anupol_demo_shots < "$PERMS_SQL"
else
  echo "  !! perms SQL missing (tools/perms-play-accounts.sql หรือ /tmp/anupol-shots/perms.sql) — menus may stay empty."
  echo "  !! regenerate: scan Gate::check/can() names from app+views, then gen-perms-sql.js"
fi

echo "[2/4] ensure roles + create/repair superadmin@gmail.com & owner@gmail.com (password 123456)..."
docker exec anupol-shots-app php artisan tinker --execute='
foreach (["super admin","owner"] as $rn) {
  Spatie\Permission\Models\Role::firstOrCreate(["name"=>$rn,"guard_name"=>"web"]);
}
$perms = Spatie\Permission\Models\Permission::all();
foreach (["super admin","owner"] as $rn) {
  Spatie\Permission\Models\Role::where("name",$rn)->where("guard_name","web")->first()->syncPermissions($perms);
}
echo "roles synced with ".count($perms)." perms\n";
$mk = function ($email, $name, $type, $role, $extra = []) {
  $u = App\Models\User::where("email", $email)->first();
  if ($u) { echo "exists ".$u->id." ".$email."\n"; }
  else {
    $u = App\Models\User::create(array_merge([
      "name"=>$name,"email"=>$email,"password"=>Hash::make("123456"),
      "type"=>$type,"lang"=>"english","profile"=>"avatar.jpg",
      "line_user_id"=>"U_demo_shots","is_active"=>1,
    ], $extra));
    echo "created ".$u->id." ".$email."\n";
  }
  $u->line_user_id = $u->line_user_id ?: "U_demo_shots";
  $u->is_active = 1;
  $u->save();
  if (!$u->hasRole($role)) $u->assignRole($role);
};
$mk("superadmin@gmail.com", "Super Admin", "super admin", "super admin");
$mk("owner@gmail.com", "Owner Demo", "owner", "owner", ["parent_id"=>1]);
'

echo "[3/4] mark email verified (email_verified_at is not fillable on User model)..."
docker exec anupol-test-db mysql -uroot anupol_demo_shots \
  -e "update users set email_verified_at=now() where email in ('superadmin@gmail.com','owner@gmail.com');"

echo "[4/4] migrate pending (XSS middleware bounces super admin to /update if code has migrations the dump lacks) + cache clear..."
docker exec anupol-shots-app php artisan migrate --force
docker exec anupol-shots-app php artisan cache:clear

echo "done — login at http://localhost:18001/login"
