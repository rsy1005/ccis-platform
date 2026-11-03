export interface DictDisplayConfig {
  /** 「名称」列 / 名称字段文案 */
  nameLabel: string
  /** 「值」列 / 值字段文案 */
  valueLabel: string
  /** 「说明」列 / 说明字段文案 */
  remarkLabel: string
  /** 新增按钮与弹窗标题使用的名词，如「职位」「角色」 */
  addLabel: string
  /** 值输入框的占位示例 */
  valueHint: string
}

const DICT_DISPLAY: Record<string, DictDisplayConfig> = {
  doctor_position: {
    nameLabel: '职位名称',
    valueLabel: '职称级别',
    remarkLabel: '说明',
    addLabel: '职位',
    valueHint: '如 正高级、副高级',
  },
  nurse_position: {
    nameLabel: '职位名称',
    valueLabel: '职称级别',
    remarkLabel: '说明',
    addLabel: '职位',
    valueHint: '如 正高级、副高级',
  },
  practice_category: {
    nameLabel: '执业类别',
    valueLabel: '执业范围',
    remarkLabel: '说明',
    addLabel: '执业类别',
    valueHint: '如 西医临床、中医临床',
  },
  department_type: {
    nameLabel: '科室类型',
    valueLabel: '主要职能',
    remarkLabel: '说明',
    addLabel: '科室类型',
    valueHint: '如 患者诊疗、检查检验',
  },
  bed_status: {
    nameLabel: '状态名称',
    valueLabel: '状态说明',
    remarkLabel: '说明',
    addLabel: '床位状态',
    valueHint: '如 患者使用中、可收治患者',
  },
  user_permission: {
    nameLabel: '角色名称',
    valueLabel: '权限范围',
    remarkLabel: '权限说明',
    addLabel: '角色',
    valueHint: '如 全部权限、诊疗权限',
  },
  news_score_rule: {
    nameLabel: '指标名称',
    valueLabel: '正常范围',
    remarkLabel: '评分区间',
    addLabel: '评分指标',
    valueHint: '如 12-20 次/分',
  },
  qc_rule: {
    nameLabel: '指标名称',
    valueLabel: '目标值',
    remarkLabel: '规则说明',
    addLabel: '质控指标',
    valueHint: '如 不低于 95%',
  },
}

const DEFAULT_DISPLAY: DictDisplayConfig = {
  nameLabel: '名称',
  valueLabel: '值',
  remarkLabel: '说明',
  addLabel: '条目',
  valueHint: '请输入内容',
}

export function getDictDisplay(code: string): DictDisplayConfig {
  return DICT_DISPLAY[code] ?? DEFAULT_DISPLAY
}
