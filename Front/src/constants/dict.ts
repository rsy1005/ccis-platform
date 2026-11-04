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

/** 医院转诊状态（与后端英文码一致）。驱动 tab 筛选、表格状态 tag、操作按钮显隐。 */
export const TRANSFER_STATUS: Record<string, DictSeedItem> = {
  DRAFT: { label: '草稿', color: 'gray' },
  SUBMITTED: { label: '待接收', color: 'orange' },
  ACCEPTED: { label: '已接收', color: 'blue' },
  DISPATCHED: { label: '转运中', color: 'cyan' },
  ARRIVED: { label: '已到院', color: 'teal' },
  COMPLETED: { label: '已完成', color: 'green' },
  CANCELED: { label: '已取消', color: 'red' },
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

/** 基层远程监护——机构类型（与后端 institutions[].type 一致）。驱动左侧机构列表的角标和图标。 */
export const INSTITUTION_TYPE: Record<string, DictSeedItem> = {
  HOSPITAL: { label: '医院', color: 'blue' },
  TOWN_HEALTH_CENTER: { label: '镇卫生院', color: 'green' },
  VILLAGE_CLINIC: { label: '村卫生室', color: 'gray' },
  MATERNAL_CHILD_CENTER: { label: '妇幼保健院', color: 'purple' },
  OTHER: { label: '其他', color: '' },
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

/** 交班中心——护理单元。驱动单元筛选、矩阵行、台账分组。 */
export const HANDOVER_UNIT: Record<string, DictSeedItem> = {
  RESCUE: { label: '抢救区', color: 'red' },
  OBSERVE: { label: '观察区（三抢）', color: 'orange' },
  FEVER: { label: '发热监护单元', color: 'teal' },
  EICU: { label: 'EICU', color: 'purple' },
}

/** 交班中心——班次。驱动矩阵列与导出列。 */
export const HANDOVER_SHIFT: Record<string, DictSeedItem> = {
  MORNING: { label: '早班', color: 'green' },
  AFTERNOON: { label: '中班', color: 'blue' },
  NIGHT: { label: '夜班', color: 'purple' },
}

/** 交班单状态机。状态色与风险色分离：状态走蓝/紫/青/绿，差异告警统一走红色。 */
export const HANDOVER_SHEET_STATUS: Record<string, DictSeedItem> = {
  DRAFT: { label: '草稿', color: 'gray' },
  SUBMITTED: { label: '已提交', color: 'blue' },
  REVIEWED: { label: '已审核', color: 'purple' },
  RECEIVED: { label: '已签收', color: 'teal' },
  LOCKED: { label: '已锁定', color: 'green' },
  NONE: { label: '未生成', color: '' },
}

/** 交班关注标签。驱动床卡角标与筛选。 */
export const HANDOVER_CLINICAL_TAG: Record<string, DictSeedItem> = {
  CONSULT_PENDING: { label: '待会诊', color: 'orange' },
  TRANSFER_PENDING: { label: '待转运', color: 'blue' },
  SURGERY_PENDING: { label: '待手术', color: 'purple' },
  EXAM_PENDING: { label: '待检查', color: 'cyan' },
  ALLERGY: { label: '过敏史', color: 'red' },
  KEY_ORDER: { label: '重点医嘱', color: 'orange' },
  ISOLATION: { label: '特殊感染', color: 'red' },
  NEW_CHANGE: { label: '本班变化', color: 'orange' },
  OVERSTAY: { label: '超时滞留', color: 'red' },
}

/** 交班患者严重程度。驱动床卡角标。 */
export const PATIENT_SEVERITY: Record<string, DictSeedItem> = {
  CRITICAL: { label: '病危', color: 'red' },
  URGENT: { label: '病重', color: 'orange' },
  GENERAL: { label: '一般', color: 'green' },
}

/** 交班台账事件类型。驱动时间线图标与颜色。 */
export const HANDOVER_EVENT_TYPE: Record<string, DictSeedItem> = {
  ADMIT: { label: '新入', color: 'green' },
  TRANSFER_IN: { label: '转入', color: 'blue' },
  TRANSFER_OUT: { label: '转出', color: 'orange' },
  DISCHARGE: { label: '离院', color: 'gray' },
  DEATH: { label: '死亡', color: 'red' },
  TRANSFER_DEPT: { label: '转科', color: 'cyan' },
  TAG_ADD: { label: '打标签', color: 'blue' },
  TAG_REMOVE: { label: '移除标签', color: 'gray' },
}

/** 病历子记录——记录类型。驱动患者详情「病程记录」表格。 */
export const CLINICAL_RECORD_TYPE: Record<string, DictSeedItem> = {
  PREHOSPITAL_FORM: { label: '院前病历', color: '' },
  NURSING: { label: '护理', color: 'blue' },
  POSITION: { label: '体位', color: '' },
  MEDICATION: { label: '用药', color: 'green' },
  TRANSFUSION: { label: '输血', color: 'red' },
  EXAM: { label: '检查', color: 'cyan' },
  TREATMENT: { label: '治疗', color: 'purple' },
  CATHETER: { label: '导管', color: '' },
  ASSIST: { label: '辅助', color: '' },
  OTHER: { label: '其他', color: 'gray' },
}

/** 病历子记录——复核状态。 */
export const CLINICAL_REVIEW_STATUS: Record<string, DictSeedItem> = {
  PENDING: { label: '待复核', color: 'orange' },
  REVIEWED: { label: '已复核', color: 'green' },
}

/** 用药/护理记录——执行状态。 */
export const EXEC_STATUS: Record<string, DictSeedItem> = {
  PENDING: { label: '待执行', color: 'orange' },
  EXECUTED: { label: '已执行', color: 'green' },
  STOPPED: { label: '已停止', color: 'gray' },
}

/** 用药记录——给药途径。 */
export const MEDICATION_ROUTE: Record<string, DictSeedItem> = {
  ORAL: { label: '口服', color: '' },
  IV: { label: '静脉', color: '' },
  IM: { label: '肌注', color: '' },
  TOPICAL: { label: '外用', color: '' },
  INHALATION: { label: '吸入', color: '' },
  OTHER: { label: '其他', color: '' },
}

/** 护理记录——护理级别。 */
export const NURSING_LEVEL: Record<string, DictSeedItem> = {
  I: { label: '一级', color: '' },
  II: { label: '二级', color: '' },
  III: { label: '三级', color: '' },
  SPECIAL: { label: '特级', color: 'red' },
}

export function dictToOptions(dict: Record<string, DictSeedItem>): DictOption[] {
  return Object.entries(dict).map(([key, meta]) => ({
    value: /^-?\d+$/.test(key) ? Number(key) : key,
    label: meta.label,
    color: meta.color,
  }))
}
