export type RoleTagType = 'danger' | 'warning' | 'primary' | 'success' | 'info'

export const ROLE_META: Record<string, { label: string; tag: RoleTagType }> = {
  ADMIN: { label: '系统管理员', tag: 'danger' },
  MEDICAL_ADMIN: { label: '医务管理员', tag: 'warning' },
  QC: { label: '质控员', tag: 'warning' },
  DISPATCHER: { label: '调度员', tag: 'primary' },
  DOCTOR: { label: '医生', tag: 'success' },
  NURSE: { label: '护士', tag: 'success' },
  VIEWER: { label: '只读访客', tag: 'info' },
}

export const ROLE_OPTIONS = Object.entries(ROLE_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))
