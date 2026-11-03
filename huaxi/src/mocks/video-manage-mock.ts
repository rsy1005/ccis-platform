import type {
  VideoManageItem,
  VideoManagePayload,
  VideoUploadLimits,
} from '@/features/system-config/video-management/types/video-manage'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 视频管理演示数据。
 * 写操作由「系统管理 → 视频管理」维护，DR 前台只读。
 */

const VIDEOS: VideoManageItem[] = [
  {
    id: '3001',
    sortNo: 1,
    category: 'EMERGENCY_RESCUE',
    categoryName: '应急急救',
    title: '成人心肺复苏标准操作',
    durationSeconds: 426,
    url: 'https://oss.huaxi-hospital.example.com/quality-video/202610/cpr-2026.mp4',
    source: '华西医院急诊科',
    publishedAt: '2026-10-01',
    description: '判断意识与呼吸，掌握胸外按压的位置、深度与频率。',
  },
  {
    id: '3002',
    sortNo: 2,
    category: 'DANGER_AVOID_SELF_RESCUE',
    categoryName: '避险自救',
    title: '地震发生时正确避险方式',
    durationSeconds: 318,
    url: 'https://oss.huaxi-hospital.example.com/quality-video/202610/earthquake-2026.mp4',
    source: '广州市健康科普信息平台',
    publishedAt: '2026-09-20',
    description: '室内避震三角空间选择、远离悬挂物与玻璃。',
  },
  {
    id: '3003',
    sortNo: 3,
    category: 'DISEASE_PREVENTION',
    categoryName: '疾病预防',
    title: '流感疫苗接种注意事项',
    durationSeconds: 265,
    url: 'https://oss.huaxi-hospital.example.com/quality-video/202610/flu-vaccine-2026.mp4',
    source: '广州市健康科普信息平台',
    publishedAt: '2026-09-12',
    description: '接种前健康问询与禁忌核对，接种后留观 30 分钟。',
  },
]

let nextId = 100

export async function mockVideoManageList(
  params: { keyword: string } & PageQuery,
): Promise<PageData<VideoManageItem>> {
  await mockDelay(200)
  const keyword = params.keyword.trim()
  const filtered = keyword ? VIDEOS.filter((item) => item.title.includes(keyword)) : VIDEOS
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: filtered.slice(start, start + params.pageSize).map((item) => ({ ...item })),
    total: filtered.length,
  }
}

export async function mockVideoUploadLimits(): Promise<VideoUploadLimits> {
  await mockDelay(150)
  return { videoMaxSizeMb: 200 }
}

export async function mockUploadVideoFile(file: File): Promise<string> {
  await mockDelay(500)
  // 演示环境：用本地 blob 地址模拟 OSS 公共读地址
  return URL.createObjectURL(file)
}

export async function mockCreateVideo(
  payload: VideoManagePayload,
  url: string,
): Promise<VideoManageItem> {
  await mockDelay(300)
  const categoryName =
    payload.category === 'EMERGENCY_RESCUE'
      ? '应急急救'
      : payload.category === 'DANGER_AVOID_SELF_RESCUE'
        ? '避险自救'
        : '疾病预防'
  const created: VideoManageItem = {
    id: `9${nextId++}`,
    sortNo: VIDEOS.length + 1,
    category: payload.category,
    categoryName,
    title: payload.title,
    durationSeconds: 0,
    url,
    source: payload.source,
    publishedAt: new Date().toISOString().slice(0, 10),
    description: payload.description,
  }
  VIDEOS.unshift(created)
  return { ...created }
}

export async function mockUpdateVideo(
  id: string,
  payload: VideoManagePayload,
): Promise<VideoManageItem> {
  await mockDelay(300)
  const item = VIDEOS.find((row) => row.id === id)
  if (!item) {
    throw new Error('该视频已被删除，请刷新后重试。')
  }
  const categoryName =
    payload.category === 'EMERGENCY_RESCUE'
      ? '应急急救'
      : payload.category === 'DANGER_AVOID_SELF_RESCUE'
        ? '避险自救'
        : '疾病预防'
  Object.assign(item, payload, { categoryName })
  return { ...item }
}

export async function mockDeleteVideo(id: string): Promise<void> {
  await mockDelay(300)
  const index = VIDEOS.findIndex((row) => row.id === id)
  if (index === -1) {
    throw new Error('该视频已被删除，请刷新后重试。')
  }
  VIDEOS.splice(index, 1)
}
