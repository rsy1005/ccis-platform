import type {
  VideoDetail,
  VideoItem,
  VideoTranscript,
} from '@/features/grassroots-dr/video-showcase/types/video'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 宣教视频演示数据。
 * 前台只读，字段对齐后端接口，接口就绪后替换。
 */

const VIDEOS: VideoItem[] = [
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
  },
  {
    id: '3004',
    sortNo: 4,
    category: 'EMERGENCY_RESCUE',
    categoryName: '应急急救',
    title: '海姆立克急救法（成人）',
    durationSeconds: 372,
    url: 'https://oss.huaxi-hospital.example.com/quality-video/202610/heimlich-2026.mp4',
    source: '县域急救培训课件',
    publishedAt: '2026-08-30',
  },
]

const DETAILS: Record<string, VideoDetail> = {
  '3001': {
    ...VIDEOS[0],
    description: '判断意识与呼吸，掌握胸外按压的位置、深度与频率，配合人工呼吸并评估复苏效果。',
    coverUrl: 'https://oss.huaxi-hospital.example.com/quality-video/202610/cpr-2026.jpg',
    sourceStatement: '本视频由华西医院急诊科制作，仅用于公众急救科普，转载请注明来源。',
    status: 'PUBLISHED',
  },
  '3002': {
    ...VIDEOS[1],
    description: '室内避震三角空间选择、远离悬挂物与玻璃、震后有序疏散与伤员初步检伤要点。',
    coverUrl: 'https://oss.huaxi-hospital.example.com/quality-video/202610/earthquake-2026.jpg',
    sourceStatement: '本视频由广州市健康科普信息平台提供，仅用于公众避险科普。',
    status: 'PUBLISHED',
  },
  '3003': {
    ...VIDEOS[2],
    description: '接种前健康问询与禁忌核对，接种后留观 30 分钟，常见不良反应观察与处置。',
    coverUrl: 'https://oss.huaxi-hospital.example.com/quality-video/202610/flu-vaccine-2026.jpg',
    sourceStatement: '本视频由广州市健康科普信息平台提供，仅用于疾病预防科普。',
    status: 'PUBLISHED',
  },
  '3004': {
    ...VIDEOS[3],
    description: '识别气道完全梗阻表现，掌握成人腹部冲击手法、站位与力度，以及意识丧失后的处置。',
    coverUrl: 'https://oss.huaxi-hospital.example.com/quality-video/202610/heimlich-2026.jpg',
    sourceStatement: '本视频由县域急救培训课件提供，仅用于临床培训。',
    status: 'PUBLISHED',
  },
}

export async function mockVideoList(params: PageQuery): Promise<PageData<VideoItem>> {
  await mockDelay(200)
  const start = (params.pageNum - 1) * params.pageSize
  return {
    list: VIDEOS.slice(start, start + params.pageSize).map((item) => ({ ...item })),
    total: VIDEOS.length,
  }
}

export async function mockVideoDetail(id: string): Promise<VideoDetail> {
  await mockDelay(200)
  const detail = DETAILS[id]
  if (!detail) {
    throw new Error('视频不存在或已下线。')
  }
  return { ...detail }
}

export async function mockVideoTranscript(id: string): Promise<VideoTranscript> {
  await mockDelay(600)
  const detail = DETAILS[id]
  return {
    text: `（演示转写）${detail?.title ?? '视频'} 语音转写结果：本节演示人工呼吸与胸外按压的正确配合节奏，按 30:2 的比例循环操作。`,
    durationSeconds: detail?.durationSeconds ?? 0,
  }
}
