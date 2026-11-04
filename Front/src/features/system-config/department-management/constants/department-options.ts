import type {
  DepartmentStatus,
  DepartmentType,
} from '@/features/system-config/department-management/types/department'

export type DepartmentTagType = 'primary' | 'success' | 'warning' | 'info' | 'danger'

export const DEPARTMENT_TYPE_META: Record<
  DepartmentType,
  { label: string; tag: DepartmentTagType }
> = {
  CLINICAL: { label: '临床科室', tag: 'primary' },
  MEDICAL_TECH: { label: '医技科室', tag: 'success' },
  NURSING: { label: '护理单元', tag: 'warning' },
  ADMIN: { label: '行政科室', tag: 'info' },
  OTHER: { label: '其他', tag: 'info' },
}

export const DEPARTMENT_STATUS_META: Record<
  DepartmentStatus,
  { label: string; tag: DepartmentTagType }
> = {
  ENABLED: { label: '启用', tag: 'success' },
  DISABLED: { label: '已停用', tag: 'info' },
}

function toOptions<T extends string>(meta: Record<T, { label: string }>) {
  return (Object.keys(meta) as T[]).map((value) => ({ value, label: meta[value].label }))
}

export const DEPARTMENT_TYPE_OPTIONS = toOptions(DEPARTMENT_TYPE_META)
export const DEPARTMENT_STATUS_OPTIONS = toOptions(DEPARTMENT_STATUS_META)
