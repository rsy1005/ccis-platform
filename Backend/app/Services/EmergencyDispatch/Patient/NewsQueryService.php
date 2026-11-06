<?php

namespace App\Services\EmergencyDispatch\Patient;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Http\Requests\EmergencyDispatch\Patient\NewsHistoryRequest;
use App\Models\ClinNewsScore;
use App\Models\ClinNewsScoreItem;
use App\Models\PatPatient;
use App\Support\PageResult;
use Illuminate\Support\Collection;

/**
 * NEWS 评分查询（接口文档 01 §4.4.11/4.4.12）。
 *
 * 最新一条 + 历史分页（时间升序，走势图友好）；
 * items 单项分数随评分返回。
 */
class NewsQueryService
{
    /**
     * @return array<string, mixed>
     */
    public function latest(int|string $patientId): array
    {
        $score = $this->findLatest($patientId);

        if ($score === null) {
            throw new BusinessException('该患者暂无 NEWS 评分记录', ResponseCode::DATA_NOT_FOUND);
        }

        return $this->present($score, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function history(NewsHistoryRequest $request): array
    {
        $patientId = (int) $request->route('patientId');

        if (! PatPatient::query()->where('id', $patientId)->exists()) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $page = $request->paginationData();

        $paginator = ClinNewsScore::query()
            ->where('patient_id', $patientId)
            ->when($request->input('startTime') !== null, fn ($q) => $q->where('calculated_at', '>=', $request->input('startTime')))
            ->when($request->input('endTime') !== null, fn ($q) => $q->where('calculated_at', '<=', $request->input('endTime')))
            ->orderBy('calculated_at')
            ->paginate($page['pageSize'], ['*'], 'pageNum', $page['pageNum']);

        $items = $this->loadItems($paginator->getCollection());

        $list = $paginator->getCollection()->map(
            fn (ClinNewsScore $score) => $this->present($score, false, $items->get($score->id, collect()))
        );

        $paginator->setCollection($list);

        return PageResult::from($paginator);
    }

    private function findLatest(int|string $patientId): ?ClinNewsScore
    {
        if (! PatPatient::query()->where('id', (int) $patientId)->exists()) {
            throw new BusinessException('患者不存在', ResponseCode::DATA_NOT_FOUND);
        }

        return ClinNewsScore::query()
            ->where('patient_id', (int) $patientId)
            ->orderByDesc('calculated_at')
            ->first();
    }

    /**
     * 批量取评分单项，避免 N+1。
     *
     * @param  \Illuminate\Support\Collection<int, ClinNewsScore>  $scores
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, ClinNewsScoreItem>>
     */
    private function loadItems(Collection $scores): Collection
    {
        if ($scores->isEmpty()) {
            return collect();
        }

        return ClinNewsScoreItem::query()
            ->whereIn('score_id', $scores->pluck('id'))
            ->orderBy('sort_no')
            ->get()
            ->groupBy('score_id');
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ClinNewsScoreItem>|null  $items
     * @return array<string, mixed>
     */
    private function present(ClinNewsScore $score, bool $withItems, ?Collection $items = null): array
    {
        $data = [
            'id' => (string) $score->id,
            'patientId' => (string) $score->patient_id,
            'totalScore' => (int) $score->total_score,
            'riskLevel' => $score->risk_level,
            'insufficientData' => (bool) $score->insufficient_data,
            'calculatedAt' => $score->calculated_at?->format('Y-m-d H:i:s'),
            'ruleVersion' => $score->rule_version,
            'source' => $score->source,
        ];

        if ($withItems) {
            $data['items'] = $this->loadItems(collect([$score]))
                ->get($score->id, collect())
                ->map(fn (ClinNewsScoreItem $item) => [
                    'itemCode' => $item->item_code,
                    'itemName' => $item->item_name,
                    'value' => $item->value,
                    'score' => (int) $item->score,
                ])
                ->values();
        }

        return $data;
    }
}
