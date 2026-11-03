<?php

namespace App\Console;

use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * 被封禁命令的替身：只要被调用就报错退出，不执行任何原命令逻辑。
 */
class BlockedCommand extends Command
{
    public function __construct(string $name)
    {
        $this->name = $name;

        parent::__construct();

        $this->setDescription('已被项目硬封锁的数据库迁移/改库命令');
        $this->setHidden(true);
    }

    /**
     * 直接拒绝，跳过参数绑定与校验，保证带任意选项也逃不过封锁。
     */
    public function run(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(sprintf(
            '<error>命令 [%s] 已被项目硬封锁：后端不得执行任何数据库迁移或改库操作，请将变更脚本交付用户执行。</error>',
            $this->getName()
        ));

        return self::FAILURE;
    }
}
