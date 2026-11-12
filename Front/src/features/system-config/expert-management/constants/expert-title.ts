export type ExpertTitleTagType = 'danger' | 'warning' | 'primary' | 'success' | 'info'

/** 专家职称元数据：编码 → 中文标签 + 标签色 */
export const EXPERT_TITLE_META: Record<string, { label: string; tag: ExpertTitleTagType }> = {
  CHIEF: { label: '主任医师', tag: 'danger' },
  DEPUTY_CHIEF: { label: '副主任医师', tag: 'warning' },
  ATTENDING: { label: '主治医师', tag: 'primary' },
  RESIDENT: { label: '住院医师', tag: 'success' },
  NURSE_PRACTITIONER: { label: '主任护师', tag: 'info' },
}

export const EXPERT_TITLE_OPTIONS = Object.entries(EXPERT_TITLE_META).map(([value, meta]) => ({
  value,
  label: meta.label,
}))
