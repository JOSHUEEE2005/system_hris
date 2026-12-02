<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(
            ['permission_key' => 'leave_requests.self_manage'],
            [
                'description' => 'Submit and view own leave requests',
                'updated_at' => now(),
            ],
        );

        $roleIds = DB::table('roles')->whereIn('slug', ['employee', 'intern'])->pluck('id');
        $permissionId = DB::table('permissions')
            ->where('permission_key', 'leave_requests.self_manage')
            ->value('id');

        foreach ($roleIds as $roleId) {
            DB::table('role_permissions')->insertOrIgnore([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    public function down(): void
    {
        $roleIds = DB::table('roles')->whereIn('slug', ['employee', 'intern'])->pluck('id');
        $permissionId = DB::table('permissions')
            ->where('permission_key', 'leave_requests.self_manage')
            ->value('id');

        if ($permissionId) {
            DB::table('role_permissions')
                ->whereIn('role_id', $roleIds)
                ->where('permission_id', $permissionId)
                ->delete();
        }
    }
};
