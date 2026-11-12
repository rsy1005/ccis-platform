/**
 * 危机状态本地映射规则（后端字段就绪前的前端约定）。
 *
 * 背景：后端患者接口暂未下发危机等级字段，由前端本地维护 1~4 级映射；
 * 展示层（shared/ui/CrisisStatusTag.vue）只消费本文件的 resolveCrisisMeta，
 * 后续后端提供字段后，仅需在数据适配层（toPatientRow 等）回填数字等级，
 * 展示层零改动。
 *
 * 等级语义：数字越小越危重。
 *   1 = Ⅰ级 危重（红） / 2 = Ⅱ级 重度（橙） / 3 = Ⅲ级 中度（蓝） / 4 = Ⅳ级 轻度（绿）
 *
 * 视觉三要素拆分，便于主题切换与扩展：
 *   tone → 颜色（组件内映射到 --color-* 语义变量，禁止硬编码色值）
 *   icon → 图标（组件内映射到 @element-plus/icons-vue 组件）
 *   label/shortLabel → 完整 / 紧凑两档文案（响应式：窄屏用 shortLabel）
 */

/** 图标名，与组件内 ICONS 表一一对应 */
export type CrisisIcon = 'warning' | 'circle-close' | 'info' | 'circle-check'

/** 危机等级视觉描述，展示组件的唯一样式依据 */
export interface CrisisMeta {
  /** 数字等级，1 最危重 */
  level: number
  /** 完整文案，如「Ⅰ级 危重」 */
  label: string
  /** 紧凑文案，窄屏 / 表格密度高时使用 */
  shortLabel: string
  /** 颜色调性：danger 红 / warning 橙 / info 蓝 / success 绿 */
  tone: 'danger' | 'warning' | 'info' | 'success'
  /** 图标名 */
  icon: CrisisIcon
}

/** 1~4 级完整映射表；新增等级只需在此追加一行 */
export const CRISIS_LEVEL_META: Record<number, CrisisMeta> = {
  1: { level: 1, label: 'Ⅰ级 危重', shortLabel: 'Ⅰ级', tone: 'danger', icon: 'warning' },
  2: { level: 2, label: 'Ⅱ级 重度', shortLabel: 'Ⅱ级', tone: 'warning', icon: 'circle-close' },
  3: { level: 3, label: 'Ⅲ级 中度', shortLabel: 'Ⅲ级', tone: 'info', icon: 'info' },
  4: { level: 4, label: 'Ⅳ级 轻度', shortLabel: 'Ⅳ级', tone: 'success', icon: 'circle-check' },
}

/**
 * 解析危机等级的视觉描述。
 * - level 为 null/undefined：返回 null（未评估，由调用方决定展示灰标还是隐藏）
 * - level 超出映射表（如后端未来扩展 5 级）：同样返回 null，避免渲染错误样式
 */
export function resolveCrisisMeta(level: number | null | undefined): CrisisMeta | null {
  if (level == null) {
    return null
  }
  return CRISIS_LEVEL_META[level] ?? null
}
