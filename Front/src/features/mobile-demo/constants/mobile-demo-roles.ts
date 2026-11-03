import type { MobileDemoRecentCall, MobileDemoRole } from '../types/mobile-demo'

/** 四个演示角色共用的最近通话示例 */
const RECENT_CALLS: MobileDemoRecentCall[] = [
  { name: '急救调度中心', number: '120', time: '10:24', kind: 'out' },
  { name: '张伟（家属）', number: '138****6621', time: '09:48', kind: 'in' },
  { name: '华西急诊科', number: '028-8542****', time: '昨天', kind: 'missed' },
]

/** 手机端演示的角色配置 */
export const MOBILE_DEMO_ROLES: MobileDemoRole[] = [
  {
    key: 'resident',
    label: '居民手机',
    status: '身份待核实患者 · 会诊短信已送达',
    message: {
      from: '华西急救中心',
      body: '您已进入急救绿色通道，会诊短信已送达。请保持电话畅通，接诊医生将在 10 分钟内与您联系。',
      time: '14:52',
    },
    recentCalls: RECENT_CALLS,
  },
  {
    key: 'grassroots',
    label: '基层医护',
    status: '基层接诊医生 · 会诊邀请待确认',
    message: {
      from: '华西远程会诊中心',
      body: '基层会诊邀请已发送，请核对患者身份与生命体征后于 10 分钟内确认，超时将自动升级至上级医院。',
      time: '14:55',
    },
    recentCalls: RECENT_CALLS,
  },
  {
    key: 'ambulance',
    label: '随车医护',
    status: '随车急救组 · 患者信息已同步',
    message: {
      from: '急救调度中心',
      body: '出车任务已派发，患者档案与车载设备数据已同步至本机，请及时接单并回传现场评估。',
      time: '14:57',
    },
    recentCalls: RECENT_CALLS,
  },
  {
    key: 'doctor',
    label: '接诊医生',
    status: '院内接诊医生 · 会诊请求待接收',
    message: {
      from: '急诊会诊平台',
      body: '新会诊请求待接收：患者疑似急性胸痛，院前心电图已上传，请尽快查看并给出处置意见。',
      time: '14:59',
    },
    recentCalls: RECENT_CALLS,
  },
]
