/** 手机端演示角色 */
export type MobileDemoRoleKey = 'resident' | 'grassroots' | 'ambulance' | 'doctor'

/** 最近通话类型 */
export type MobileDemoCallKind = 'in' | 'out' | 'missed'

/** 最近通话示例 */
export interface MobileDemoRecentCall {
  name: string
  number: string
  time: string
  kind: MobileDemoCallKind
}

/** 会诊短信 */
export interface MobileDemoMessage {
  from: string
  body: string
  time: string
}

/** 单个角色的手机演示配置 */
export interface MobileDemoRole {
  key: MobileDemoRoleKey
  label: string
  /** 页签下方的演示状态说明 */
  status: string
  message: MobileDemoMessage
  recentCalls: MobileDemoRecentCall[]
}
