<?php

namespace App\Support\Database;

use Illuminate\Database\Migrations\Migrator;
use RuntimeException;

/**
 * 迁移器封锁替身。
 *
 * 命令层与入口层都已拦截，这里再兜住「绕过 Artisan 直接取 migrator 调 run」的路径，
 * 确保迁移能力在框架内部也彻底不可用。
 */
class BlockedMigrator extends Migrator
{
    public function run($paths = [], array $options = [])
    {
        $this->refuse();
    }

    public function runPending(array $migrations, array $options = [])
    {
        $this->refuse();
    }

    public function rollback($paths = [], array $options = [])
    {
        $this->refuse();
    }

    public function reset($paths = [], $pretend = false)
    {
        $this->refuse();
    }

    public function requireFiles(array $files)
    {
        $this->refuse();
    }

    public function deleteRepository()
    {
        $this->refuse();
    }

    private function refuse(): void
    {
        throw new RuntimeException(
            '数据库迁移已被项目硬封锁：禁止执行迁移，请将变更脚本交付用户执行。'
        );
    }
}
