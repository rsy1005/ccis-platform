<?php

namespace App\Models;

use App\Enums\MessageCategory;
use App\Enums\MessageLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * 消息（msg_message）。
 *
 * 按接收人投递，无 updated_at 列，故关闭时间戳自动维护，created_at 显式赋值。
 */
class MsgMessage extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'msg_message';

    protected $fillable = [
        'receiver_id',
        'category',
        'level',
        'title',
        'description',
        'biz_type',
        'biz_id',
        'target_path',
        'target_query',
        'read_at',
        'created_at',
    ];

    protected $casts = [
        'category' => MessageCategory::class,
        'level' => MessageLevel::class,
        'target_query' => 'array',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
    ];
}
