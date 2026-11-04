import type {
  OcrIdCardPayload,
  OcrIdCardResult,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { mockIdCardOcr } from '@/mocks/patient-register-mock'
import { isMockEnabled } from '@/utils/env'
import { httpPost } from '@/utils/request'

export type { OcrIdCardPayload, OcrIdCardResult }

/**
 * 证件 OCR 识别 · POST /v1/ocr/id-card。
 * 后端暂无文件上传接口，imageUrl 由调用方提供；mock 关闭时请求真实后端。
 */
export function recognizeIdCard(payload: OcrIdCardPayload): Promise<OcrIdCardResult> {
  if (!isMockEnabled()) {
    // 识别失败的提示由登记页统一展示，避免拦截器与调用方重复弹出。
    return httpPost<OcrIdCardResult>('/v1/ocr/id-card', payload, { silent: true })
  }
  return mockIdCardOcr(payload.imageUrl)
}
