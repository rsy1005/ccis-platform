import type { ShiftCode, ShiftWindow } from '@/features/handover-center/types/handover-unit'
import {
  getCutHour,
  minutesOf,
  shiftLabelOf,
  shiftOrder,
  shiftTemplateOf,
  shiftTimeText,
} from '@/features/handover-center/constants/shift-config'

/** YYYY-MM-DD（本地时区） */
export function toDateKey(date: Date): string {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function parseDateKey(dateKey: string): Date {
  const [year, month, day] = dateKey.split('-').map(Number)
  return new Date(year, month - 1, day)
}

/** 交班日算法：切日点可配（默认 08:00），凌晨归属前一天 */
export function businessDateOf(at: Date | string = new Date()): string {
  const date = typeof at === 'string' ? new Date(at) : new Date(at.getTime())
  if (date.getHours() < getCutHour()) {
    date.setDate(date.getDate() - 1)
  }
  return toDateKey(date)
}

/** 班次窗口：按当前班次模板计算，夜班归属交班日的次日 */
export function getShiftWindow(businessDate: string, shiftCode: ShiftCode): ShiftWindow {
  const template = shiftTemplateOf(shiftCode, businessDate)
  const base = parseDateKey(businessDate)
  if (shiftCode === 'NIGHT') {
    base.setDate(base.getDate() + 1)
  }
  const [startHour, startMinute] = template.start.split(':').map(Number)
  const [endHour, endMinute] = template.end.split(':').map(Number)
  const start = new Date(
    base.getFullYear(),
    base.getMonth(),
    base.getDate(),
    startHour ?? 0,
    startMinute ?? 0,
  )
  const end = new Date(
    base.getFullYear(),
    base.getMonth(),
    base.getDate(),
    endHour ?? 0,
    endMinute ?? 0,
  )
  if (minutesOf(template.end) <= minutesOf(template.start)) {
    end.setDate(end.getDate() + 1)
  }
  return { businessDate, shiftCode, startAt: start.toISOString(), endAt: end.toISOString() }
}

/** 当前所处班次窗口 */
export function currentShiftWindow(now: Date = new Date()): ShiftWindow {
  const businessDate = businessDateOf(now)
  for (const shiftCode of shiftOrder()) {
    const window = getShiftWindow(businessDate, shiftCode)
    if (isWithin(now.toISOString(), window)) {
      return window
    }
  }
  return getShiftWindow(businessDate, 'MORNING')
}

export const SHIFT_LABELS: Record<ShiftCode, string> = {
  MORNING: '早班',
  AFTERNOON: '中班',
  NIGHT: '夜班',
}

export const SHIFT_TIME_RANGE: Record<ShiftCode, string> = {
  MORNING: '08:00–16:00',
  AFTERNOON: '16:00–24:00',
  NIGHT: '次日 00:00–08:00',
}

/** 可配置后的班次名称 */
export function shiftLabel(shiftCode: ShiftCode, businessDate?: string): string {
  return shiftLabelOf(shiftCode, businessDate)
}

/** 可配置后的班次时间文案 */
export function shiftTimeRange(shiftCode: ShiftCode, businessDate?: string): string {
  return shiftTimeText(shiftCode, businessDate)
}

/** 判断时间点是否落在窗口内 */
export function isWithin(at: string, window: ShiftWindow): boolean {
  const time = new Date(at).getTime()
  return time >= new Date(window.startAt).getTime() && time < new Date(window.endAt).getTime()
}

/** 是否在窗口开始前已离开（用于原有数计算） */
export function isBefore(at: string | undefined, window: ShiftWindow): boolean {
  if (!at) {
    return false
  }
  return new Date(at).getTime() < new Date(window.startAt).getTime()
}
