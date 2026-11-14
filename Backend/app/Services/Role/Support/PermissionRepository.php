<?php

namespace App\Services\Role\Support;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\SysPermissionPage;
use App\Support\SystemConfig\PermissionCatalog;

/**
 * 权限编码 → sys_permission_page 主键解析。
 *
 * 编码必须存在于系统权限字典；字典中尚未落库的编码按字典定义补齐，
 * 保证 sys_role_page 外键始终可引用。
 */
class PermissionRepository
{
    /**
     * @param  array<int, mixed>  $codes
     * @return array<int, int>
     */
    public function idsForCodes(array $codes): array
    {
        $codes = $this->normalize($codes);

        foreach ($codes as $code) {
            if (! PermissionCatalog::has($code)) {
                throw new BusinessException("权限编码 {$code} 不存在", ResponseCode::PARAM_ERROR, null, 422);
            }
        }

        $ids = [];

        foreach ($codes as $code) {
            $definition = PermissionCatalog::find($code);

            $permission = SysPermissionPage::query()->firstOrCreate(
                ['name' => $code],
                [
                    'display_name' => $definition['name'],
                    'module' => $definition['module'],
                    'sort_no' => PermissionCatalog::sortNo($code),
                    'visible' => true,
                    'guard_name' => 'api',
                ]
            );

            $ids[] = (int) $permission->id;
        }

        return $ids;
    }

    /**
     * 去空、去重并保持顺序。
     *
     * @param  array<int, mixed>  $codes
     * @return array<int, string>
     */
    private function normalize(array $codes): array
    {
        $codes = array_map(
            static fn ($code) => is_string($code) ? trim($code) : '',
            $codes
        );

        return array_values(array_unique(array_filter($codes, static fn (string $code) => $code !== '')));
    }
}
