import type {
  ShiftCode,
  ShiftOverride,
  ShiftTemplate,
} from '@/features/handover-center/types/handover-unit'
import {
  DEFAULT_SHIFT_TEMPLATES,
  SHIFT_CODES,
} from '@/features/handover-center/types/handover-unit'

/**
 * 班次模板运行态配置。
 * 设置页保存后调用 configureShift，班次窗口、切日点、标题时间全部随之变化。
 */
let templates: ShiftTemplate[] = DEFAULT_SHIFT_TEMPLATES.map((item) => ({ ...item }))
let overrides: ShiftOverride[] = []
let cutHour = 8

export function configureShift(input: {
  templates?: ShiftTemplate[]
  overrides?: ShiftOverride[]
  cutHour?: number
}) {
  if (input.templates?.length) {
    templates = input.templates.map((item) => ({ ...item }))
  }
  if (input.overrides) {
    overrides = input.overrides.map((item) => ({
      businessDate: item.businessDate,
      templates: item.templates.map((template) => ({ ...template })),
    }))
  }
  if (input.cutHour !== undefined) {
    cutHour = input.cutHour
  }
}

export function getCutHour(): number {
  return cutHour
}

/** 某交班日生效的班次模板（优先按日覆盖） */
export function shiftTemplatesOf(businessDate?: string): ShiftTemplate[] {
  if (businessDate) {
    const override = overrides.find((item) => item.businessDate === businessDate)
    if (override) {
      return override.templates
    }
  }
  return templates
}

export function shiftTemplateOf(code: ShiftCode, businessDate?: string): ShiftTemplate {
  const list = shiftTemplatesOf(businessDate)
  return (
    list.find((item) => item.code === code) ??
    DEFAULT_SHIFT_TEMPLATES.find((item) => item.code === code)!
  )
}

export function shiftLabelOf(code: ShiftCode, businessDate?: string): string {
  return shiftTemplateOf(code, businessDate).label
}

/** 班次时间文案：08:00–16:00 / 次日 00:00–08:00 */
export function shiftTimeText(code: ShiftCode, businessDate?: string): string {
  const template = shiftTemplateOf(code, businessDate)
  const overnight = code === 'NIGHT' || isOvernight(template)
  return `${overnight ? '次日 ' : ''}${template.start}–${template.end === '24:00' ? '24:00' : template.end}`
}

export function isOvernight(template: ShiftTemplate): boolean {
  return minutesOf(template.end) <= minutesOf(template.start)
}

export function minutesOf(time: string): number {
  const [hour, minute] = time.split(':').map(Number)
  return (hour ?? 0) * 60 + (minute ?? 0)
}

export function allShiftTemplates(): ShiftTemplate[] {
  return templates
}

export function shiftOrder(): ShiftCode[] {
  const enabled = templates.filter((item) => item.enabled).map((item) => item.code)
  const order = SHIFT_CODES.filter((code) => enabled.includes(code))
  return order.length ? order : [...SHIFT_CODES]
}
