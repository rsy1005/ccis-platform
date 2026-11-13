<?php

namespace App\Services\Expert;

use App\Models\SysExpert;
use App\Services\Expert\Support\ExpertPresenter;

/**
 * 专家详情（GET /api/v1/experts/{id}）。
 */
class ExpertDetailService
{
    public function __construct(private readonly ExpertPresenter $presenter) {}

    /**
     * @return array<string, mixed>
     */
    public function show(string $expertId): array
    {
        $expert = SysExpert::query()->findOrFail((int) $expertId);

        return $this->presenter->format($expert);
    }
}
