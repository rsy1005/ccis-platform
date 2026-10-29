import type { DictOption, DictSeedItem } from '@/shared/types/dict-option'

export const USER_STATUS: Record<string, DictSeedItem> = {
  0: { label: '禁用', color: 'red' },
  1: { label: '启用', color: 'green' },
}

export const ORDER_STATUS: Record<string, DictSeedItem> = {
  PENDING: { label: '待处理', color: 'orange' },
  PROCESSING: { label: '处理中', color: 'blue' },
  COMPLETED: { label: '已完成', color: 'green' },
}

/** 医院转诊状态（唯一真值来源）。驱动 tab 筛选、表格状态 tag、操作按钮显隐。 */
export const TRANSFER_STATUS: Record<string, DictSeedItem> = {
  PENDING_INIT: { label: '待发起', color: 'gray' },
  PENDING_RECEIVE: { label: '待接收', color: 'orange' },
  RECEIVED: { label: '已接收', color: 'blue' },
  IN_TRANSIT: { label: '转运中', color: 'cyan' },
  COMPLETED: { label: '已完成', color: 'green' },
  REJECTED: { label: '已拒绝', color: 'red' },
}

/** 转诊方向：基层→上级（上转）或 上级→基层（下转） */
export const TRANSFER_DIRECTION: Record<string, DictSeedItem> = {
  UP: { label: '上转', color: 'green' },
  DOWN: { label: '下转', color: 'orange' },
}

/** 五大中心——接收会诊状态（120 车 / 下级机构发起）。驱动列表 tab 与状态 tag。 */
export const RECEIVE_CONSULT_STATUS: Record<string, DictSeedItem> = {
  PENDING: { label: '待处理', color: 'orange' },
  PROCESSING: { label: '处理中', color: 'blue' },
  PROCESSED: { label: '已处理', color: 'green' },
}

/** 紧急程度 */
export const EMERGENCY_LEVEL: Record<string, DictSeedItem> = {
  CRITICAL: { label: '危急（红）', color: 'red' },
  URGENT: { label: '紧急（黄）', color: 'orange' },
  GENERAL: { label: '一般（绿）', color: 'green' },
}

/** 辖区内医院/机构列表（用于底部胶囊筛选 + 弹窗下拉） */
export const HOSPITAL_LIST: Record<string, DictSeedItem> = {
  huaxi: { label: '四川大学华西医院', color: 'blue' },
  weiyuan: { label: '威远县人民医院', color: '' },
  emergency: { label: '急诊科', color: '' },
  lianjie: { label: '连界卫生院', color: '' },
  observation: { label: '观察区', color: '' },
  chuanshi: { label: '船石村卫生室', color: '' },
  remote: { label: '远程监护', color: '' },
}

/** ICU 床位状态。驱动卡片角标颜色、筛选 tab。 */
export const ICU_BED_STATUS: Record<string, DictSeedItem> = {
  CRITICAL: { label: '危重', color: 'red' },
  ATTENTION: { label: '关注', color: 'orange' },
  STABLE: { label: '平稳', color: 'green' },
  EMPTY: { label: '空床', color: 'gray' },
}

/** 床位全景——床位占用/使用状态。驱动床位格子的颜色和图例。 */
export const BED_STATUS: Record<string, DictSeedItem> = {
  OCCUPIED: { label: '已占用', color: 'green' },
  CLEANING: { label: '待清洁', color: 'orange' },
  MAINTENANCE: { label: '维护中', color: 'purple' },
  AVAILABLE: { label: '空床', color: 'gray' },
}

/** 床位全景——床位类型。驱动科室分组标题左侧的小徽章。 */
export const BED_TYPE: Record<string, DictSeedItem> = {
  ICU: { label: '重症医学科', color: 'red' },
  ERS: { label: '急诊科', color: 'orange' },
  RESP: { label: '呼吸科', color: 'blue' },
  CARD: { label: '心内科', color: 'purple' },
  NEURO: { label: '神经内科', color: 'teal' },
  GENERAL: { label: '普通病房', color: '' },
}

/** 基层远程监护——机构类型。驱动左侧机构列表的角标和图标。 */
export const INSTITUTION_TYPE: Record<string, DictSeedItem> = {
  COUNTY_HOSPITAL: { label: '县人民医院', color: 'blue' },
  TOWN_HEALTH: { label: '镇卫生院', color: 'green' },
  VILLAGE: { label: '村卫生室', color: 'gray' },
}

/** 床旁设备——设备状态。驱动主表格状态 tag、筛选 tab、操作按钮显隐。 */
export const DEVICE_STATUS: Record<string, DictSeedItem> = {
  IDLE: { label: '空闲可领', color: 'gray' },
  BOUND: { label: '已绑定', color: 'blue' },
  IN_USE: { label: '使用中', color: 'green' },
  MAINTENANCE: { label: '维修中', color: 'red' },
}

/** 床旁设备——归还状态。驱动「结束使用」弹窗的状态选择。 */
export const DEVICE_RETURN_STATE: Record<string, DictSeedItem> = {
  NORMAL: { label: '正常', color: 'green' },
  ABNORMAL_OK: { label: '异常 可回位', color: 'orange' },
  NEED_REPAIR: { label: '需要维修', color: 'red' },
}

export function dictToOptions(dict: Record<string, DictSeedItem>): DictOption[] {
  return Object.entries(dict).map(([key, meta]) => ({
    value: /^-?\d+$/.test(key) ? Number(key) : key,
    label: meta.label,
    color: meta.color,
  }))
}
