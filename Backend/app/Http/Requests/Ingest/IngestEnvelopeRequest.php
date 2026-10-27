<?php

namespace App\Http\Requests\Ingest;

use App\Enums\ResponseCode;
use App\Services\Ingest\AckCode;
use App\Support\Result;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * 外部来源事件信封的结构校验。
 *
 * 只校验与来源无关的结构与必填字段；
 * 结构版本、契约版本、来源身份等需要来源注册信息的规则由 Service 校验。
 */
class IngestEnvelopeRequest extends FormRequest
{
    public function authorize(): bool
    {
        // 来源身份由 source.auth 中间件校验
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'envelopeId' => ['required', 'string', 'max:191'],
            'envelopeVersion' => ['required', 'string', 'max:32'],
            'eventType' => ['required', 'string', 'max:191'],
            'payloadSchemaVersion' => ['required', 'string', 'max:32'],
            'source' => ['required', 'array'],
            'source.sourceSystemId' => ['required', 'string', 'max:191'],
            'source.sourceContractId' => ['required', 'string', 'max:191'],
            'source.sourceSchemaVersion' => ['required', 'string', 'max:32'],
            'traceId' => ['required', 'string', 'max:191'],
            'payload' => ['present'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'envelopeId.required' => '信封缺少必填字段: envelopeId',
            'envelopeVersion.required' => '信封缺少必填字段: envelopeVersion',
            'eventType.required' => '信封缺少必填字段: eventType',
            'payloadSchemaVersion.required' => '信封缺少必填字段: payloadSchemaVersion',
            'source.required' => 'source 必须是对象',
            'source.array' => 'source 必须是对象',
            'source.sourceSystemId.required' => 'source 缺少必填字段: sourceSystemId',
            'source.sourceContractId.required' => 'source 缺少必填字段: sourceContractId',
            'source.sourceSchemaVersion.required' => 'source 缺少必填字段: sourceSchemaVersion',
            'traceId.required' => '信封缺少必填字段: traceId',
            'payload.present' => '信封缺少 payload',
        ];
    }

    /**
     * 校验失败仍按统一 Result 返回，同时在 data 中保留 ACK 错误分类，
     * 便于外部来源按既有语义区分 VALIDATION。
     */
    protected function failedValidation(Validator $validator): void
    {
        $message = $validator->errors()->first();

        throw new HttpResponseException(
            Result::error(
                ResponseCode::PARAM_ERROR,
                $message,
                [
                    'ack' => AckCode::REJECTED,
                    'error' => AckCode::KIND_VALIDATION,
                    'message' => $message,
                ],
                422
            )
        );
    }
}
