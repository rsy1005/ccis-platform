export type VideoCategory = 'EMERGENCY_RESCUE' | 'DANGER_AVOID_SELF_RESCUE' | 'DISEASE_PREVENTION'

/** 宣教视频列表行（GET /dr/videos） */
export interface VideoItem {
  id: string
  sortNo: number
  category: VideoCategory
  categoryName: string
  title: string
  durationSeconds: number
  url: string
  source: string
  publishedAt: string
}

/** 宣教视频详情（GET /dr/videos/{id}） */
export interface VideoDetail extends VideoItem {
  description: string
  coverUrl: string
  sourceStatement: string
  status: string
}

/** 语音转文字结果（辅助工具，假数据） */
export interface VideoTranscript {
  text: string
  durationSeconds: number
}
