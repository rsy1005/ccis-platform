import type { ExpertWorkStatus } from '@/features/system-config/expert-management/types/expert-management'

/** 专家工作状态元数据：繁忙 / 空闲，支持手动切换与实时展示 */
export const EXPERT_WORK_STATUS_META: Record<
  ExpertWorkStatus,
  { label: string; tag: 'danger' | 'success' }
> = {
  BUSY: { label: '繁忙', tag: 'danger' },
  FREE: { label: '空闲', tag: 'success' },
}
