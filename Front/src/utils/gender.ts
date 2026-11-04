import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'

/** 性别文案，全项目统一使用 male / female 码 */
export const GENDER_LABELS: Record<Gender, string> = {
  male: '男',
  female: '女',
  unknown: '未知',
}

/** 按性别码取文案，未知值回退为破折号 */
export function formatGender(gender?: Gender | string): string {
  if (!gender) {
    return '—'
  }
  return GENDER_LABELS[gender as Gender] ?? String(gender)
}
