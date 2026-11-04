<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Models\PatTempNoSeq;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 临时编号序列（pat_temp_no_seq，接口文档 01 §4.4.16）。
 *
 * 编号规则 TMP{yyyyMMdd}{4 位序号}，全局唯一；
 * 预留 30 分钟超时自动回收，已使用的编号永不复用；
 * 同一 clientRequestId 重复预取返回同一编号。
 */
class TempNoService
{
    /** 预留时长（分钟） */
    private const RESERVE_MINUTES = 30;

    /**
     * 预取一个临时编号。
     *
     * @return array{tempNo: string, reservedUntil: string, reservedToken: string}
     */
    public function reserve(?string $clientRequestId): array
    {
        $clientRequestId = $this->normalize($clientRequestId);

        return DB::transaction(function () use ($clientRequestId) {
            $this->releaseExpired();

            if ($clientRequestId !== null) {
                $existing = PatTempNoSeq::query()
                    ->where('client_request_id', $clientRequestId)
                    ->where('status', PatTempNoSeq::STATUS_RESERVED)
                    ->where('reserved_until', '>', now())
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return $this->present($existing);
                }
            }

            return $this->present($this->createReserved($clientRequestId));
        });
    }

    /**
     * 建档占用临时编号：回传编号有效则占用，无效/被占用则服务端重新生成。
     *
     * @return array{tempNo: string, reassigned: bool}
     */
    public function assign(?string $tempNo, int $patientId): array
    {
        $tempNo = $this->normalize($tempNo);

        return DB::transaction(function () use ($tempNo, $patientId) {
            $this->releaseExpired();

            if ($tempNo !== null) {
                $row = PatTempNoSeq::query()
                    ->where('temp_no', $tempNo)
                    ->lockForUpdate()
                    ->first();

                if ($row !== null
                    && $row->status === PatTempNoSeq::STATUS_RESERVED
                    && $row->reserved_until > now()) {
                    $this->markUsed($row, $patientId);

                    return ['tempNo' => $row->temp_no, 'reassigned' => false];
                }
            }

            // 未回传 / 已被占用 / 预留过期：服务端重新生成并直接占用
            $row = $this->createReserved(null);
            $this->markUsed($row, $patientId);

            return ['tempNo' => $row->temp_no, 'reassigned' => $tempNo !== null];
        });
    }

    /**
     * 回收过期预留，编号可被重新分配。
     */
    private function releaseExpired(): void
    {
        PatTempNoSeq::query()
            ->where('status', PatTempNoSeq::STATUS_RESERVED)
            ->where('reserved_until', '<=', now())
            ->update(['status' => PatTempNoSeq::STATUS_RELEASED]);
    }

    private function markUsed(PatTempNoSeq $row, int $patientId): void
    {
        $row->status = PatTempNoSeq::STATUS_USED;
        $row->used_at = now();
        $row->patient_id = $patientId;
        $row->save();
    }

    /**
     * 生成下一条当日编号；唯一索引冲突时递增重试。
     */
    private function createReserved(?string $clientRequestId): PatTempNoSeq
    {
        $today = now()->startOfDay();
        $prefix = 'TMP'.now()->format('Ymd');

        $seq = (int) PatTempNoSeq::query()
            ->where('temp_date', $today->format('Y-m-d'))
            ->max('seq');

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $seq++;

            try {
                return PatTempNoSeq::query()->create([
                    'temp_no' => $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'temp_date' => $today->format('Y-m-d'),
                    'seq' => $seq,
                    'client_request_id' => $clientRequestId,
                    'reserved_token' => 'tk-'.Str::lower(Str::random(6)),
                    'status' => PatTempNoSeq::STATUS_RESERVED,
                    'reserved_at' => now(),
                    'reserved_until' => now()->addMinutes(self::RESERVE_MINUTES),
                    'created_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // 并发抢号：序号递增重试
                continue;
            }
        }

        throw new \RuntimeException('临时编号生成失败，请重试');
    }

    /**
     * @return array{tempNo: string, reservedUntil: string, reservedToken: string}
     */
    private function present(PatTempNoSeq $row): array
    {
        return [
            'tempNo' => $row->temp_no,
            'reservedUntil' => $row->reserved_until?->format('Y-m-d H:i:s'),
            'reservedToken' => $row->reserved_token,
        ];
    }

    private function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
