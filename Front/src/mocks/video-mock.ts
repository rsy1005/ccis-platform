import type { VideoItem } from '@/features/grassroots-dr/video-showcase/types/video'

/**
 * 操作技能视频演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
export const videoShowcaseItems: VideoItem[] = [
  {
    id: 1,
    category: '应急急救',
    title: '心肺复苏操作要点（胸外按压与人工呼吸）',
    source: '广州市健康科普信息平台',
    description: '判断意识与呼吸，掌握胸外按压的位置、深度与频率，配合人工呼吸并评估复苏效果。',
  },
  {
    id: 2,
    category: '避险自救',
    title: '地震发生时正确避险方式',
    source: '广州市健康科普信息平台',
    description: '室内避震三角空间选择、远离悬挂物与玻璃、震后有序疏散与伤员初步检伤要点。',
  },
  {
    id: 3,
    category: '疾病预防',
    title: '流感疫苗接种注意事项',
    source: '广州市健康科普信息平台',
    description: '接种前健康问询与禁忌核对，接种后留观 30 分钟，常见不良反应观察与处置。',
  },
  {
    id: 4,
    category: '应急急救',
    title: '海姆立克急救法（成人）',
    source: '县域急救培训课件',
    description: '识别气道完全梗阻表现，掌握成人腹部冲击手法、站位与力度，以及意识丧失后的处置。',
  },
]
