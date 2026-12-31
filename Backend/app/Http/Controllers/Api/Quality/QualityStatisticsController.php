<?php

namespace App\Http\Controllers\Api\Quality;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quality\QualityStatisticsRequest;
use App\Services\Quality\StatisticsService;
use App\Support\Result;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 医疗质控 · 质控统计接口（接口文档 06 §4.4）。
 */
class QualityStatisticsController extends Controller
{
    public function __construct(
        private readonly StatisticsService $statisticsService,
    ) {}

    /**
     * 4.4.1 总览指标卡。
     */
    public function overview(QualityStatisticsRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->statisticsService->overview($request->range()));
    }

    /**
     * 4.4.2 科室维度统计。
     */
    public function departments(QualityStatisticsRequest $request): JsonResponse
    {
        return Result::success('获取成功', $this->statisticsService->departments($request->range()));
    }

    /**
     * 4.4.3 医生维度统计（分页）。
     */
    public function doctors(QualityStatisticsRequest $request): JsonResponse
    {
        $pagination = $request->paginationData();

        return Result::success('获取成功', $this->statisticsService->doctors(
            $request->range(),
            $request->filters(),
            $pagination['pageNum'],
            $pagination['pageSize']
        ));
    }

    /**
     * 4.4.4 导出（CSV 流式下载，带 BOM 可直接用 Excel 打开）。
     */
    public function export(QualityStatisticsRequest $request): StreamedResponse
    {
        $rows = $this->statisticsService->exportRows($request->range());
        $filename = 'quality-statistics-'.$request->range()['start'].'_'.$request->range()['end'].'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');

            if ($stream === false) {
                return;
            }

            // UTF-8 BOM：Excel 打开中文不乱码
            fwrite($stream, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($stream, $row);
            }

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
