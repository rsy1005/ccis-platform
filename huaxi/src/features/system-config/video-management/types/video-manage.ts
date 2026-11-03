export type VideoManageCategory =
  'EMERGENCY_RESCUE' | 'DANGER_AVOID_SELF_RESCUE' | 'DISEASE_PREVENTION'

export interface VideoManageItem {
  id: string
  sortNo: number
  category: VideoManageCategory
  categoryName: string
  title: string
  durationSeconds: number
  url: string
  source: string
  publishedAt: string
  description: string
}

export interface VideoManagePayload {
  title: string
  category: VideoManageCategory
  description: string
  source: string
}

export interface VideoUploadLimits {
  videoMaxSizeMb: number
}
