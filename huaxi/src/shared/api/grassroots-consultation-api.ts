import type { ConsultationRoomView } from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import type {
  ConsultationMode,
  ConsultationStatus,
  ConsultationType,
  GrassrootsConsultationForm,
  GrassrootsConsultationRow,
} from '@/mocks/grassroots-consultation-mock'
import {
  mockCreateGrassrootsConsultation,
  mockFetchGrassrootsConsultations,
  mockFinishGrassrootsConsultation,
  mockGrassrootsConsultationRoom,
} from '@/mocks/grassroots-consultation-mock'

export type {
  ConsultationMode,
  ConsultationStatus,
  ConsultationType,
  GrassrootsConsultationForm,
  GrassrootsConsultationRow,
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchGrassrootsConsultations(): Promise<GrassrootsConsultationRow[]> {
  return mockFetchGrassrootsConsultations()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function createGrassrootsConsultation(form: GrassrootsConsultationForm) {
  return mockCreateGrassrootsConsultation(form)
}

/** 基层会诊工作区详情 · GET /consultations/grassroots/{id}/room */
export function fetchGrassrootsConsultationRoom(id: string): Promise<ConsultationRoomView> {
  return mockGrassrootsConsultationRoom(id)
}

/** 结束基层会诊 · POST /consultations/grassroots/{id}/finish */
export function finishGrassrootsConsultation(id: string): Promise<GrassrootsConsultationRow> {
  return mockFinishGrassrootsConsultation(id)
}
