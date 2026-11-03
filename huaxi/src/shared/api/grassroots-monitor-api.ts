import type {
  ConsultationForm,
  ConsultationRequest,
} from '@/features/emergency-dispatch/remote-consultation/types/consultation'
import type {
  ArchiveTabKey,
  GrassrootsArchive,
  GrassrootsBedMonitor,
  GrassrootsMonitorOverview,
  GrassrootsRecordItem,
  GrassrootsVitalSign,
  GrassrootsVitalTrendPoint,
  InstitutionType,
  RemoteInstitution,
  RemoteVitalRow,
  Severity,
} from '@/mocks/grassroots-monitor-mock'
import {
  mockFetchGrassrootsArchive,
  mockFetchGrassrootsBedMonitor,
  mockFetchGrassrootsMonitor,
  mockFetchGrassrootsVitalSeries,
  tickGrassrootsVitals,
} from '@/mocks/grassroots-monitor-mock'
import {
  mockConsultationJoinUrl,
  mockCreateConsultation,
  mockMonitorConsultations,
} from '@/mocks/remote-consultation-mock'

export type {
  ArchiveTabKey,
  GrassrootsArchive,
  GrassrootsBedMonitor,
  GrassrootsMonitorOverview,
  GrassrootsRecordItem,
  GrassrootsVitalSign,
  GrassrootsVitalTrendPoint,
  InstitutionType,
  RemoteInstitution,
  RemoteVitalRow,
  Severity,
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchGrassrootsMonitor(): Promise<GrassrootsMonitorOverview> {
  return mockFetchGrassrootsMonitor()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function tickGrassrootsSnapshot(rows: RemoteVitalRow[]): Promise<RemoteVitalRow[]> {
  return Promise.resolve(tickGrassrootsVitals(rows))
}

/** 基层远程监护视频会话 · GET /consultations?source=GRASSROOTS&bizCategory=MONITOR */
export function fetchMonitorConsultations(): Promise<ConsultationRequest[]> {
  return mockMonitorConsultations()
}

/** 入会链接 · 短时效现签。 */
export function fetchMonitorJoinUrl(id: number): Promise<string> {
  return mockConsultationJoinUrl(id)
}

/** 发起远程监护会诊 · POST /consultations（bizCategory=MONITOR）。 */
export function createMonitorConsultation(
  session: ConsultationRequest,
): Promise<ConsultationRequest> {
  const form: ConsultationForm = {
    patientName: session.patientName,
    patientNo: session.patientNo,
    gender: session.gender,
    age: session.age,
    chiefComplaint: session.chiefComplaint,
    organizationName: session.organizationName,
    departmentName: session.departmentName,
    targetHospitalName: session.targetHospitalName,
    targetDepartmentName: session.targetDepartmentName,
    doctorName: session.doctorName,
    note: session.note,
    appointmentTime: session.appointmentTime,
  }
  return mockCreateConsultation(form, {
    bizCategory: 'MONITOR',
    source: 'GRASSROOTS',
    roomName: session.roomName ?? session.departmentName,
    rtcStatus: session.rtcStatus ?? 'ONLINE',
  })
}

/** 床位监护弹窗：视频源对应患者的实时体征与四类记录。 */
export function fetchGrassrootsBedMonitor(feedId: string): Promise<GrassrootsBedMonitor> {
  return mockFetchGrassrootsBedMonitor(feedId)
}

/** 体征时序 · GET /grassroots-monitor/admissions/{feedId}/vitals */
export function fetchGrassrootsVitalSeries(feedId: string): Promise<GrassrootsVitalTrendPoint[]> {
  return mockFetchGrassrootsVitalSeries(feedId)
}

/** 患者档案弹窗：基本资料、病情概览与分类记录。 */
export function fetchGrassrootsArchive(feedId: string): Promise<GrassrootsArchive> {
  return mockFetchGrassrootsArchive(feedId)
}
