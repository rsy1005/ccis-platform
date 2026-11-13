type TagType = 'primary' | 'success' | 'warning' | 'danger' | 'info'

interface StatusMeta {
  label: string
  tag: TagType
}

/**
 * 会诊状态英文码 → 中文展示与标签色。
 *
 * **同时覆盖两套枚举**：
 * - 旧枚举 ConsultationStatus（详情接口）：PENDING / WAITING_ACCEPT / ONGOING / FINISHED / CANCELED
 * - 新枚举 ConsultationListItemStatus（列表接口 4.3.1）：WAITING / ACCEPTED / IN_PROGRESS / FINISHED / CANCELLED
 */
export const CONSULTATION_STATUS_META: Record<string, StatusMeta> = {
  // —— 旧枚举（详情接口）——
  PENDING: { label: '待开始', tag: 'warning' },
  WAITING_ACCEPT: { label: '待会诊', tag: 'danger' },
  ONGOING: { label: '会诊中', tag: 'primary' },
  FINISHED: { label: '已完成', tag: 'success' },
  CANCELED: { label: '已取消', tag: 'info' },
  // —— 新枚举（列表接口 4.3.1）——
  WAITING: { label: '待会诊', tag: 'danger' },
  ACCEPTED: { label: '待开始', tag: 'warning' },
  IN_PROGRESS: { label: '会诊中', tag: 'primary' },
  CANCELLED: { label: '已取消', tag: 'info' },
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

/** 会诊状态中文文案（同时接受新旧两套枚举值） */
export function consultationStatusText(status: string) {
  return CONSULTATION_STATUS_META[status]?.label ?? status
}

/** 会诊状态标签色（同时接受新旧两套枚举值） */
export function consultationStatusTag(status: string): TagType {
  return CONSULTATION_STATUS_META[status]?.tag ?? 'info'
}

/** 列表状态筛选项（01B §3.1 status 参数，仅列表新枚举） */
export const CONSULTATION_LIST_STATUS_OPTIONS: { value: string; label: string }[] = [
  { value: 'WAITING', label: '待会诊' },
  { value: 'ACCEPTED', label: '待开始' },
  { value: 'IN_PROGRESS', label: '会诊中' },
  { value: 'FINISHED', label: '已结束' },
  { value: 'CANCELLED', label: '已取消' },
]

/** 会诊来源筛选项（01B §2.3 source 枚举） */
export const CONSULTATION_SOURCE_OPTIONS: { value: string; label: string }[] = [
  { value: 'AMBULANCE', label: '救护车' },
  { value: 'GRASSROOTS', label: '基层' },
  { value: 'HOSPITAL', label: '医院' },
  { value: 'EMERGENCY', label: '急诊' },
]
