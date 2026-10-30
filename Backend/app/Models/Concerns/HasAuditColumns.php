<?php

namespace App\Models\Concerns;

use App\Support\Context\RequestContext;
use Illuminate\Database\Eloquent\Model;

/**
 * 审计列自动填充（created_by / updated_by）。
 *
 * 只给确实有这两列的表使用（模型上 use 本 Trait 即为声明），
 * 不在基类里做「列是否存在」的探测——那会给每次写入多加一条元数据查询。
 *
 * 取当前 JWT 用户；无登录上下文（队列、命令行、外部来源接入）时保持为空，
 * 不写 0 或 system 之类的伪用户，避免审计失真。
 */
trait HasAuditColumns
{
    public static function bootHasAuditColumns(): void
    {
        static::creating(function (Model $model): void {
            $userId = RequestContext::userId();

            if ($userId === null) {
                return;
            }

            if ($model->getAttribute('created_by') === null) {
                $model->setAttribute('created_by', $userId);
            }

            if ($model->getAttribute('updated_by') === null) {
                $model->setAttribute('updated_by', $userId);
            }
        });

        static::updating(function (Model $model): void {
            $userId = RequestContext::userId();

            if ($userId !== null) {
                $model->setAttribute('updated_by', $userId);
            }
        });
    }
}
