<?php

namespace App\Support\SystemConfig;

/**
 * 权限点字典（系统预置，只读）。
 *
 * 与《角色权限接口文档》§4「权限点清单」一一对应；
 * actions 仅用于前端标签展示，鉴权以 code 为准。
 */
final class PermissionCatalog
{
    /**
     * @return array<int, array{code: string, name: string, module: string, actions: array<int, string>}>
     */
    public static function all(): array
    {
        return [
            ['code' => 'dispatch:event', 'name' => '急救事件', 'module' => 'dispatch', 'actions' => ['查看', '创建', '修改', '删除', '关闭']],
            ['code' => 'dispatch:realtime', 'name' => '实时出警', 'module' => 'dispatch', 'actions' => ['查看', '调度', '补录']],
            ['code' => 'dispatch:transfer', 'name' => '医院转诊', 'module' => 'dispatch', 'actions' => ['查看', '创建', '流转']],
            ['code' => 'warning:overview', 'name' => '预警总览', 'module' => 'warning', 'actions' => ['查看', '导出']],
            ['code' => 'warning:ledger', 'name' => '预警台账', 'module' => 'warning', 'actions' => ['查看', '处置', '升级', '忽略']],
            ['code' => 'warning:department', 'name' => '科室监控', 'module' => 'warning', 'actions' => ['查看', '复评', '归档']],
            ['code' => 'warning:focus', 'name' => '重点关注', 'module' => 'warning', 'actions' => ['查看']],
            ['code' => 'quality:board', 'name' => '质控整改看板', 'module' => 'quality', 'actions' => ['查看', '登记', '处理']],
            ['code' => 'quality:statistics', 'name' => '质控统计', 'module' => 'quality', 'actions' => ['查看', '导出']],
            ['code' => 'quality:standard', 'name' => '质控标准', 'module' => 'quality', 'actions' => ['查看', '新增', '修改', '启停']],
            ['code' => 'quality:rule', 'name' => '质控规则', 'module' => 'quality', 'actions' => ['查看', '新增', '修改', '试跑', '执行']],
            ['code' => 'patient:list', 'name' => '患者列表', 'module' => 'patient', 'actions' => ['查看', '修改']],
            ['code' => 'patient:detail', 'name' => '患者详情', 'module' => 'patient', 'actions' => ['查看']],
            ['code' => 'patient:register', 'name' => '患者登记', 'module' => 'patient', 'actions' => ['查看', '登记']],
            ['code' => 'bed:overview', 'name' => '床位全景', 'module' => 'bed', 'actions' => ['查看']],
            ['code' => 'bed:device', 'name' => '床旁设备', 'module' => 'bed', 'actions' => ['查看']],
            ['code' => 'system:user', 'name' => '用户管理', 'module' => 'system', 'actions' => ['查看', '新增', '修改', '删除', '重置密码']],
            ['code' => 'system:department', 'name' => '科室管理', 'module' => 'system', 'actions' => ['查看', '新增', '修改', '启停']],
            ['code' => 'system:expert', 'name' => '专家管理', 'module' => 'system', 'actions' => ['查看', '新增', '修改', '删除', '启停']],
            ['code' => 'system:duty', 'name' => '值班管理', 'module' => 'system', 'actions' => ['查看', '新增', '修改', '启停']],
            ['code' => 'system:role', 'name' => '角色权限', 'module' => 'system', 'actions' => ['查看']],
            ['code' => 'system:video', 'name' => '视频管理', 'module' => 'system', 'actions' => ['查看', '上传', '编辑', '删除']],
            ['code' => 'system:audit', 'name' => '操作审计日志', 'module' => 'system', 'actions' => ['查看']],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function codes(): array
    {
        return array_column(self::all(), 'code');
    }

    public static function has(string $code): bool
    {
        return in_array($code, self::codes(), true);
    }

    /**
     * @return array{code: string, name: string, module: string, actions: array<int, string>}|null
     */
    public static function find(string $code): ?array
    {
        foreach (self::all() as $item) {
            if ($item['code'] === $code) {
                return $item;
            }
        }

        return null;
    }

    public static function sortNo(string $code): int
    {
        foreach (self::all() as $index => $item) {
            if ($item['code'] === $code) {
                return $index + 1;
            }
        }

        return 0;
    }
}
