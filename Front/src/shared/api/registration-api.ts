import type {
  RegisterForm,
  SceneRegistrationPayload,
  SceneRegistrationResult,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { mockSceneRegistration } from '@/mocks/patient-register-mock'
import { isMockEnabled } from '@/utils/env'
import { httpPost } from '@/utils/request'

export type { SceneRegistrationPayload, SceneRegistrationResult }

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
