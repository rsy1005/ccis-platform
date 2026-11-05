import type { ScreenOverview } from '@/features/gis-map/types/screen-overview'
import { mockDelay } from '@/mocks/mock-delay'

const MOCK_DELAY_MS = 300

function isoMinutesAgo(minutes: number) {
  return new Date(Date.now() - minutes * 60_000).toISOString()
}

const MOCK_OVERVIEW: ScreenOverview = {
  staffOnDuty: {
    doctors: 23,
    nurses: 41,
    hospitalName: '威远县人民医院',
    updatedAt: isoMinutesAgo(3),
  },
  nodeLoads: [
    { nodeId: 'wy-01', er: 8, bedsFree: 14, occupancyRate: 0.82, tight: false, updatedAt: isoMinutesAgo(1) },
    { nodeId: 'wy-02', er: 3, bedsFree: 3, occupancyRate: 0.93, tight: true, updatedAt: isoMinutesAgo(1) },
    { nodeId: 'wy-03', er: 2, bedsFree: 4, occupancyRate: 0.71, tight: false, updatedAt: isoMinutesAgo(2) },
    { nodeId: 'wy-04', er: 1, bedsFree: 2, occupancyRate: 0.55, tight: false, updatedAt: isoMinutesAgo(2) },
    { nodeId: 'df-01', er: 12, bedsFree: 18, occupancyRate: 0.9, tight: true, updatedAt: isoMinutesAgo(1) },
    { nodeId: 'df-02', er: 5, bedsFree: 9, occupancyRate: 0.68, tight: false, updatedAt: isoMinutesAgo(2) },
    { nodeId: 'df-03', er: 4, bedsFree: 7, occupancyRate: 0.62, tight: false, updatedAt: isoMinutesAgo(2) },
    { nodeId: 'df-04', er: 2, bedsFree: 5, occupancyRate: 0.74, tight: false, updatedAt: isoMinutesAgo(3) },
    { nodeId: 'df-05', er: 3, bedsFree: 2, occupancyRate: 0.95, tight: true, updatedAt: isoMinutesAgo(1) },
    { nodeId: 'df-06', er: 3, bedsFree: 4, occupancyRate: 0.7, tight: false, updatedAt: isoMinutesAgo(3) },
    { nodeId: 'df-07', er: 1, bedsFree: 3, occupancyRate: 0.5, tight: false, updatedAt: isoMinutesAgo(4) },
    { nodeId: 'df-08', er: 1, bedsFree: 2, occupancyRate: 0.58, tight: false, updatedAt: isoMinutesAgo(4) },
  ],
  dispatchStats: {
    todayEvents: 42,
    todayDispatched: 38,
    todayClosed: 29,
    avgResponseSeconds: 512,
    vehicleStatusCount: {
      idle: 6,
      dispatching: 2,
      onScene: 3,
      returning: 1,
      offline: 1,
    },
  },
  screenAlerts: [
    {
      id: 'al-1001',
      level: 'critical',
      source: 'warning',
      text: '张明 · 24h 评分 9 分（待处理）',
      occurredAt: isoMinutesAgo(2),
    },
    {
      id: 'al-1002',
      level: 'high',
      source: 'dispatch',
      text: '威远县连界镇车祸伤，1 车出车中',
      occurredAt: isoMinutesAgo(6),
    },
    {
      id: 'al-1003',
      level: 'critical',
      source: 'icu',
      text: '李芳 · ICU-03 床位病情转危重',
      occurredAt: isoMinutesAgo(14),
    },
    {
      id: 'al-1004',
      level: 'critical',
      source: 'warning',
      text: '陈建国 · 肌钙蛋白 I 12.5 ng/mL（待处理）',
      occurredAt: isoMinutesAgo(18),
    },
    {
      id: 'al-1005',
      level: 'high',
      source: 'dispatch',
      text: '威远县新场镇老年患者摔伤，1 车转运中',
      occurredAt: isoMinutesAgo(23),
    },
    {
      id: 'al-1006',
      level: 'high',
      source: 'icu',
      text: '赵明 · ICU-06 床位 NEWS 评分升至 7 分',
      occurredAt: isoMinutesAgo(31),
    },
  ],
  serverTime: new Date().toISOString(),
}

/** 监控大屏聚合快照演示数据（对应 GET /screen/overview）。 */
export function mockScreenOverview(): Promise<ScreenOverview> {
  return mockDelay(MOCK_DELAY_MS).then(() => MOCK_OVERVIEW)
}
