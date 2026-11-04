import type {
  Push120Payload,
  Push120Result,
  RegisterForm,
  SceneRegistrationPayload,
  SceneRegistrationResult,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { mockPush120Registration, mockSceneRegistration } from '@/mocks/patient-register-mock'
import { isMockEnabled } from '@/utils/env'
import { httpPost } from '@/utils/request'

export type { Push120Payload, Push120Result, SceneRegistrationPayload, SceneRegistrationResult }

/**
 * 现场登记建档 · POST /v1/registrations。
 * mock 关闭时请求真实后端；demoForm 仅供 mock 补全演示患者列表，不进入请求体。
 */
export function registerScenePatient(
  payload: SceneRegistrationPayload,
  demoForm?: RegisterForm,
): Promise<SceneRegistrationResult> {
  if (!isMockEnabled()) {
    return httpPost<SceneRegistrationResult>('/v1/registrations', payload)
  }
  return mockSceneRegistration(payload, demoForm)
}

/**
 * 120 患者推送登记 · POST /v1/registrations/120-push。
 * 按来源记录号 sourceId 幂等，重复推送返回已有结果（created=false）。
 */
export function push120Registration(payload: Push120Payload): Promise<Push120Result> {
  if (!isMockEnabled()) {
    return httpPost<Push120Result>('/v1/registrations/120-push', payload)
  }
  return mockPush120Registration(payload)
}
