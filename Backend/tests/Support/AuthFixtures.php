<?php

namespace Tests\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * 登录认证用例的数据夹具。
 *
 * 只造业务数据，不建表、不改结构；密码用 bcrypt 哈希，与生产一致。
 */
trait AuthFixtures
{
    private int $fixtureSeq = 0;

    protected function makeLoginUser(array $attributes = []): User
    {
        $seq = ++$this->fixtureSeq;

        return User::query()->create(array_merge([
            'login_name' => 'login'.$seq,
            'password_hash' => Hash::make('Passw0rd@2026'),
            'name' => '登录医生'.$seq,
            'gender' => 'MALE',
            'status' => 'ENABLED',
            'employment_status' => 'ACTIVE',
        ], $attributes));
    }

    /**
     * 建一条角色并绑定给用户（登录响应要回角色列表）。
     */
    protected function makeRole(string $code, string $displayName, int $sortNo = 10): int
    {
        $id = (int) DB::table('sys_role')->insertGetId([
            'name' => $code,
            'display_name' => $displayName,
            'sort_no' => $sortNo,
            'status' => 'ENABLED',
            'guard_name' => 'api',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    protected function bindRole(int $userId, int $roleId): void
    {
        DB::table('sys_user_role')->insert([
            'user_id' => $userId,
            'model_type' => 'user',
            'role_id' => $roleId,
        ]);
    }
}
