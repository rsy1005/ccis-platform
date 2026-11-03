import type {
  VideoManageCategory,
  VideoManageItem,
  VideoManagePayload,
  VideoUploadLimits,
} from '@/features/system-config/video-management/types/video-manage'
import type { PageQuery } from '@/shared/types/page-result'
import {
  mockCreateVideo,
  mockDeleteVideo,
  mockUpdateVideo,
  mockUploadVideoFile,
  mockVideoManageList,
  mockVideoUploadLimits,
} from '@/mocks/video-manage-mock'

export type { VideoManageCategory, VideoManageItem, VideoManagePayload, VideoUploadLimits }

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchVideoManageList(params: { keyword: string } & PageQuery) {
  return mockVideoManageList(params)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function fetchVideoUploadLimits() {
  return mockVideoUploadLimits()
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function uploadVideoFile(file: File) {
  return mockUploadVideoFile(file)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function createVideo(payload: VideoManagePayload, url: string) {
  return mockCreateVideo(payload, url)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function updateVideo(id: string, payload: VideoManagePayload) {
  return mockUpdateVideo(id, payload)
}

/** 演练环境统一使用本地 mock，不发起真实网络请求。 */
export function deleteVideo(id: string) {
  return mockDeleteVideo(id)
}
