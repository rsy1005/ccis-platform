import type {
  ConsultationStatus,
  ConsultationType,
  GrassrootsConsultationForm,
  GrassrootsConsultationRow,
} from '@/mocks/grassroots-consultation-mock'
import {
  mockCreateGrassrootsConsultation,
  mockFetchGrassrootsConsultations,
} from '@/mocks/grassroots-consultation-mock'

export type {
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
