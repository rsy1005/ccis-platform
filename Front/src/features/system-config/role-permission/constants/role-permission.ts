/** 角色权限模块字典 · 与后端权限模块枚举保持一致 */
export const PERMISSION_MODULE_LABELS: Record<
  'dispatch' | 'warning' | 'quality' | 'patient' | 'bed' | 'system',
  string
> = {
  dispatch: '急救调度',
  warning: '院内预警',
  quality: '医疗质控',
  patient: '患者管理',
  bed: '床位设备',
  system: '系统配置',
}
