<?php

namespace App\Services\Ingest;

use App\Models\SourceRegistry;

/**
 * 事件信封的契约语义校验（基线详细设计 §24.3）。
 *
 * 信封的结构与必填字段由 IngestEnvelopeRequest 负责；
 * 这里只做需要来源注册信息才能判断的业务规则：
 * 结构版本、契约版本、来源自报身份。
 *
 * 原则：未知结构版本不得猜测解析（§7.7）。
 */
class EnvelopeValidator
{
    /** 本系统支持的信封结构版本 */
    private const SUPPORTED_ENVELOPE_VERSIONS = ['1.0'];

    /**
     * 校验通过返回 null；否则返回 [错误分类, 说明]。
     *
     * @param  array<string,mixed>  $env
     * @return array{0:string,1:string}|null
     */
    public function validate(array $env, SourceRegistry $source): ?array
    {
        // 未知结构版本不得猜测解析
        if (! in_array($env['envelopeVersion'], self::SUPPORTED_ENVELOPE_VERSIONS, true)) {
            return [
                AckCode::KIND_SCHEMA,
                sprintf(
                    '信封结构版本不支持: %s（本系统支持 %s）',
                    $env['envelopeVersion'],
                    implode('/', self::SUPPORTED_ENVELOPE_VERSIONS)
                ),
            ];
        }

        // 载荷结构版本必须与该来源注册的契约版本一致
        if (($env['payloadSchemaVersion'] ?? '') !== $source->schema_version) {
            return [
                AckCode::KIND_SCHEMA,
                sprintf(
                    '载荷结构版本不支持: %s（本契约支持 %s）',
                    $env['payloadSchemaVersion'] ?? '(空)',
                    $source->schema_version
                ),
            ];
        }

        // 来源自报身份必须与注册一致
        if (($env['source']['sourceSystemId'] ?? '') !== $source->source_system_id) {
            return [AckCode::KIND_AUTH, '来源标识与凭据不匹配'];
        }

        if (($env['source']['sourceContractId'] ?? '') !== $source->contract_id) {
            return [
                AckCode::KIND_SCHEMA,
                sprintf(
                    '契约标识不匹配: 报文为 %s，来源注册为 %s',
                    $env['source']['sourceContractId'] ?? '(空)',
                    $source->contract_id
                ),
            ];
        }

        return null;
    }
}
