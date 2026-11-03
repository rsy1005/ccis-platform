import type { ConsultationStatus } from '@/features/emergency-dispatch/remote-consultation/types/consultation'

type TagType = 'primary' | 'success' | 'warning' | 'danger' | 'info'

interface StatusMeta {
  label: string
  tag: TagType
}

/** 会诊状态英文码 → 中文展示与标签色 */
export const CONSULTATION_STATUS_META: Record<ConsultationStatus, StatusMeta> = {
  PENDING: { label: '待开始', tag: 'warning' },
  WAITING_ACCEPT: { label: '待会诊', tag: 'danger' },
  ONGOING: { label: '会诊中', tag: 'primary' },
  FINISHED: { label: '已完成', tag: 'success' },
  CANCELED: { label: '已取消', tag: 'info' },
}

/** 会诊素材分类 */
export const MATERIAL_CATEGORY_OPTIONS = ['病历文书', '影像资料', '检验报告', '其他'] as const

/** 会诊房间参会角色 → 中文 */
const ROOM_ROLE_LABELS: Record<string, string> = {
  host: '主持人',
  initiator: '发起人',
  member: '成员',
}

/** 会诊房间参会角色中文文案 */
export function consultationRoomRoleLabel(role: string) {
  return ROOM_ROLE_LABELS[role] ?? role
}

/** 会诊状态中文文案 */
export function consultationStatusText(status: ConsultationStatus) {
  return CONSULTATION_STATUS_META[status].label
}

/** 会诊状态标签色 */
export function consultationStatusTag(status: ConsultationStatus) {
  return CONSULTATION_STATUS_META[status].tag
}
