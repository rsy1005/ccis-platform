<?php

namespace App\Services\Simhub\Client;

use App\Enums\ResponseCode;
use App\Exceptions\BusinessException;
use App\Services\Simhub\Http\SimhubHttpClient;
use App\Services\Simhub\Support\SimhubValue;

/**
 * 医院侧客户端（凭据 X-App-Id / X-App-Secret）。
 *
 * 仅保留患者与医生相关的 5 个接口：
 *   API-04 患者档案、API-05 就诊记录、C01 刷证读卡、
 *   N01 院前病历、API-01 职工目录。
 *
 * 科室目录、车辆、监护、报警、视频、派车等接口不在本次范围内。
 * 本类只负责调用与分页归一；落库映射见 App\Services\Simhub\Mapper。
 */
final class HospitalSimhubClient
{
    public function __construct(private readonly SimhubHttpClient $http) {}

    /**
     * API-04 患者档案：patientId / medicalRecordNo / idCardNo / residentCardNo 四选一。
     *
     * 四者都不传时模拟器返回 601，属调用方 Bug；404 是业务正常结果，返回 null。
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>|null
     */
    public function patientProfile(array $query): ?array
    {
        $query = SimhubValue::query($query, ['patientId', 'medicalRecordNo', 'idCardNo', 'residentCardNo']);

        if ($query === []) {
            throw new BusinessException(
                '患者标识四选一必填（patientId/medicalRecordNo/idCardNo/residentCardNo）',
                ResponseCode::PARAM_ERROR,
                null,
                422,
            );
        }

        return $this->http->get(SimhubHttpClient::SIDE_HOSPITAL, '/patient/profile', $query, null, 'API-04', true);
    }

    /**
     * API-05 就诊记录列表。
     *
     * @param  array<string, mixed>  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, mixed>}
     */
    public function encounters(array $filters): array
    {
        $query = SimhubValue::query(
            $filters,
            ['patientId', 'healthcareRecordNo', 'medicalRecordNo', 'deptId', 'startTime', 'endTime'],
        );
        $query += SimhubValue::pageParams($filters);

        $data = $this->http->get(SimhubHttpClient::SIDE_HOSPITAL, '/encounter/list', $query, null, 'API-05');

        return SimhubValue::page($data ?? []);
    }

    /**
     * C01 刷证读卡：idCardNo 必填，号不存在返回 404。
     *
     * @return array<string, mixed>
     */
    public function readIdCard(string $idCardNo): array
    {
        $idCardNo = trim($idCardNo);

        if ($idCardNo === '') {
            throw new BusinessException('身份证号 idCardNo 不能为空', ResponseCode::PARAM_ERROR, null, 422);
        }

        return $this->http->get(
            SimhubHttpClient::SIDE_HOSPITAL,
            '/idcard/read',
            ['idCardNo' => $idCardNo],
            null,
            'C01',
        ) ?? [];
    }

    /**
     * N01 院前病历列表（可选，只读展示）。
     *
     * @param  array<string, mixed>  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, mixed>}
     */
    public function prehospitalRecords(array $filters): array
    {
        $query = SimhubValue::query(
            $filters,
            ['patientId', 'eventNo', 'ambulanceCode', 'startTime', 'endTime'],
        );
        $query += SimhubValue::pageParams($filters);

        $data = $this->http->get(SimhubHttpClient::SIDE_HOSPITAL, '/prehospital/record/list', $query, null, 'N01');

        return SimhubValue::page($data ?? []);
    }

    /**
     * API-01 职工目录（15 分钟全量）。
     *
     * @param  array<string, mixed>  $filters
     * @return array{pageNum: int, pageSize: int, total: int, list: array<int, mixed>}
     */
    public function staffList(array $filters): array
    {
        if (array_key_exists('status', $filters) && $filters['status'] !== null && $filters['status'] !== '') {
            if (! in_array((string) $filters['status'], ['0', '1'], true)) {
                throw new BusinessException('职工状态 status 仅支持 0 停用 / 1 启用', ResponseCode::PARAM_ERROR, null, 422);
            }
        }

        $query = SimhubValue::query($filters, ['deptId', 'status', 'keyword']);
        $query += SimhubValue::pageParams($filters);

        $data = $this->http->get(SimhubHttpClient::SIDE_HOSPITAL, '/staff/list', $query, null, 'API-01');

        return SimhubValue::page($data ?? []);
    }
}
