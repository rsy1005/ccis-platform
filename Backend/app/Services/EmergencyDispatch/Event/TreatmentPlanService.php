<?php

namespace App\Services\EmergencyDispatch\Event;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Models\ClinNewsScore;
use App\Models\EmsEvent;
use App\Models\EmsTreatmentPlan;
use App\Services\EmergencyDispatch\Support\TextArray;

/**
 * 救治方案查询（GET /api/v1/events/{id}/treatment-plan）。
 *
 * 优先取事件已命中的方案，其次按主诉关键字匹配，最后按接入类型匹配；
 * 方案只读，附带最新 NEWS 评分摘要（读系统计算结果）。
 */
class TreatmentPlanService
{
    /**
     * @return array<string, mixed>
     */
    public function forEvent(int|string $eventId): array
    {
        $event = EmsEvent::query()->find($eventId);

        if ($event === null) {
            throw new BusinessException('急救事件不存在', ResponseCode::DATA_NOT_FOUND);
        }

        $plan = $this->matchPlan($event);
        $news = $this->latestNews($event);

        return [
            'eventId' => (string) $event->id,
            'plan' => $plan === null ? null : $this->formatPlan($plan),
            'latestNews' => $news === null ? null : [
                'id' => (string) $news->id,
                'totalScore' => (int) $news->total_score,
                'riskLevel' => $news->risk_level,
                'source' => $news->source,
                'ruleVersion' => $news->rule_version,
                'calculatedAt' => $news->calculated_at?->format('Y-m-d H:i:s'),
                'insufficientData' => (bool) $news->insufficient_data,
            ],
        ];
    }

    private function matchPlan(EmsEvent $event): ?EmsTreatmentPlan
    {
        if ($event->treatment_plan_id !== null) {
            $plan = EmsTreatmentPlan::query()->with('steps')->find($event->treatment_plan_id);

            if ($plan !== null) {
                return $plan;
            }
        }

        $complaint = trim((string) $event->chief_complaint);

        if ($complaint !== '') {
            $plan = $this->findByComplaint($complaint);

            if ($plan !== null) {
                return $plan;
            }
        }

        return $this->findByAccess((string) $event->source);
    }

    private function findByComplaint(string $complaint): ?EmsTreatmentPlan
    {
        return EmsTreatmentPlan::query()
            ->with('steps')
            ->where('enabled', true)
            ->where('match_type', 'COMPLAINT')
            ->orderBy('id')
            ->get()
            ->first(function (EmsTreatmentPlan $plan) use ($complaint): bool {
                foreach (TextArray::toArray($plan->keywords) as $keyword) {
                    if (mb_stripos($complaint, $keyword) !== false) {
                        return true;
                    }
                }

                return false;
            });
    }

    private function findByAccess(string $source): ?EmsTreatmentPlan
    {
        if ($source === '') {
            return null;
        }

        return EmsTreatmentPlan::query()
            ->with('steps')
            ->where('enabled', true)
            ->where('match_type', 'ACCESS')
            ->orderBy('id')
            ->get()
            ->first(fn (EmsTreatmentPlan $plan): bool => in_array($source, TextArray::toArray($plan->access_types), true));
    }

    private function latestNews(EmsEvent $event): ?ClinNewsScore
    {
        $score = ClinNewsScore::query()
            ->where('event_id', $event->id)
            ->orderByDesc('calculated_at')
            ->orderByDesc('id')
            ->first();

        if ($score !== null || $event->patient_id === null) {
            return $score;
        }

        return ClinNewsScore::query()
            ->where('patient_id', $event->patient_id)
            ->orderByDesc('calculated_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPlan(EmsTreatmentPlan $plan): array
    {
        return [
            'id' => (string) $plan->id,
            'planCode' => $plan->plan_code,
            'title' => $plan->title,
            'matchType' => $plan->match_type,
            'source' => $plan->source,
            'versionNo' => $plan->version_no,
            'content' => $plan->content,
            'steps' => $plan->steps->map(fn ($step): array => [
                'seq' => (int) $step->seq,
                'title' => $step->title,
                'detail' => $step->detail,
            ])->all(),
        ];
    }
}
