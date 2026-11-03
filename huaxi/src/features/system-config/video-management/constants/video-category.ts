import type { VideoManageCategory } from '@/features/system-config/video-management/types/video-manage'

export const VIDEO_CATEGORY_OPTIONS: Array<{ value: VideoManageCategory; label: string }> = [
  { value: 'EMERGENCY_RESCUE', label: '应急急救' },
  { value: 'DANGER_AVOID_SELF_RESCUE', label: '避险自救' },
  { value: 'DISEASE_PREVENTION', label: '疾病预防' },
]
