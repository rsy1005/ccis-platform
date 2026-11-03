<?php

namespace App\Services\Consultation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 会诊编号生成器（cst_consultation.consult_no）。
 *
 * 规则（用户确认方案 A）：CNS + yyyyMMdd + 全局序列后三位。
 * seq_cst_consult_no 全局递增，取 nextval 后对 1000 取模拼尾，
 * 日期变化自然错开；跨日回绕极小概率与同日早前编号重复，
 * 由 uk_cst_consultation_no 兜底、调用方捕获 23505 后重试取号。
 */
class ConsultNoGenerator
{
    /** 全局序号（PostgreSQL 序列，随建表变更脚本创建） */
    private const SEQUENCE = 'seq_cst_consult_no';

    public function generate(): string
    {
        // 序列名不能走占位符（nextval 的参数是 regclass，绑定文本会报函数不存在），
        // 这里用常量拼字符串，不接受任何外部输入。
        $sequence = (int) DB::selectOne('SELECT nextval(\''.self::SEQUENCE.'\') AS value')->value;
        $tail = str_pad((string) ($sequence % 1000), 3, '0', STR_PAD_LEFT);

        return 'CNS'.now()->format('Ymd').$tail;
    }

    /**
     * 23505 是否由会诊编号唯一索引触发。
     */
    public static function isConsultNoConflict(string $message): bool
    {
        return Str::contains($message, 'uk_cst_consultation_no');
    }
}
