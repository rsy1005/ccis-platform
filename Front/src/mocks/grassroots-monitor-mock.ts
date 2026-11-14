import type { Gender } from '@/features/emergency-dispatch/patient-list/types/patient'
import { mockDelay } from '@/mocks/mock-delay'
import { getMonitorConsultationCount } from '@/mocks/remote-consultation-mock'

/**
 * 框架演示数据。
 * 字段仅用于把基层远程监护视图跑通，不能当作正式接口字段。
 */

export type InstitutionType =
  'HOSPITAL' | 'TOWN_HEALTH_CENTER' | 'VILLAGE_CLINIC' | 'MATERNAL_CHILD_CENTER' | 'OTHER'
export type Severity = 'CRITICAL' | 'ATTENTION' | 'STABLE'

export interface RemoteInstitution {
  id: string
  name: string
  type: InstitutionType
  online: boolean
  patientCount: number
}

export interface RemoteVitalRow {
  id: string
  /** 监护来源，如"远程/观察床 03"、"基层 汤医生" */
  source: string
  patientName: string
  diagnosis: string
  hr: number | null
  spo2: number | null
  rr: number | null
  temp: number | null
  nibp: string
  news: number
  severity: Severity
}

export interface GrassrootsMonitorOverview {
  institutions: RemoteInstitution[]
  vitals: RemoteVitalRow[]
  stats: {
    institutionCount: number
    online: number
    feedCount: number
    criticalCount: number
    attentionCount: number
    stableCount: number
  }
}

const INSTITUTIONS: RemoteInstitution[] = [
  { id: 'inst-hx', name: '华西医院', type: 'HOSPITAL', online: true, patientCount: 3 },
  { id: 'inst-nj1', name: '内江一院', type: 'HOSPITAL', online: true, patientCount: 2 },
  { id: 'inst-wy', name: '威远县医院', type: 'HOSPITAL', online: true, patientCount: 4 },
  {
    id: 'inst-xj',
    name: '威远县界牌镇卫生院',
    type: 'TOWN_HEALTH_CENTER',
    online: true,
    patientCount: 2,
  },
  {
    id: 'inst-yx',
    name: '威远县越溪镇卫生院',
    type: 'TOWN_HEALTH_CENTER',
    online: true,
    patientCount: 2,
  },
  {
    id: 'inst-js',
    name: '威远县连界镇卫生院',
    type: 'TOWN_HEALTH_CENTER',
    online: true,
    patientCount: 1,
  },
]

const VITALS: RemoteVitalRow[] = [
  {
    id: 'vr-01',
    source: '远程/观察床 03',
    patientName: '吴明超 33岁',
    diagnosis: '先心严重监护',
    hr: 102,
    spo2: 94,
    rr: 22,
    temp: null,
    nibp: '168/98',
    news: 6,
    severity: 'ATTENTION',
  },
  {
    id: 'vr-02',
    source: '基层 汤医生',
    patientName: '冯建军 54岁',
    diagnosis: '远程监护 · 主动触发需急诊转诊',
    hr: 102,
    spo2: 94,
    rr: 22,
    temp: null,
    nibp: '168/98',
    news: 6,
    severity: 'CRITICAL',
  },
  {
    id: 'vr-03',
    source: '远程/观察床 01',
    patientName: '张佳美 55岁',
    diagnosis: '急性脑卒中 溶栓后',
    hr: 78,
    spo2: 97,
    rr: 16,
    temp: 36,
    nibp: '132/82',
    news: 2,
    severity: 'STABLE',
  },
  {
    id: 'vr-04',
    source: '远程/观察床 02',
    patientName: '吴明涛 55岁',
    diagnosis: '重症肺炎恢复期',
    hr: 88,
    spo2: 95,
    rr: 18,
    temp: 37,
    nibp: '124/76',
    news: 3,
    severity: 'STABLE',
  },
  {
    id: 'vr-05',
    source: '主动远程监护',
    patientName: '赵敏 68岁',
    diagnosis: 'COPD 急性加重',
    hr: 110,
    spo2: 90,
    rr: 24,
    temp: null,
    nibp: '110/70',
    news: 7,
    severity: 'CRITICAL',
  },
  {
    id: 'vr-06',
    source: '远程/观察床 04',
    patientName: '何桂香 71岁',
    diagnosis: '心力衰竭利尿期',
    hr: 96,
    spo2: 93,
    rr: 20,
    temp: 37,
    nibp: '142/86',
    news: 5,
    severity: 'ATTENTION',
  },
  {
    id: 'vr-07',
    source: '基层 刘医生',
    patientName: '罗世海 66岁',
    diagnosis: '2型糖尿病伴酮症',
    hr: 108,
    spo2: 91,
    rr: 23,
    temp: 38,
    nibp: '96/58',
    news: 7,
    severity: 'CRITICAL',
  },
]

function buildStats() {
  let criticalCount = 0
  let attentionCount = 0
  let stableCount = 0
  for (const v of VITALS) {
    if (v.severity === 'CRITICAL') {
      criticalCount++
    } else if (v.severity === 'ATTENTION') {
      attentionCount++
    } else if (v.severity === 'STABLE') {
      stableCount++
    }
  }
  return {
    institutionCount: INSTITUTIONS.length,
    online: INSTITUTIONS.filter((i) => i.online).length,
    feedCount: getMonitorConsultationCount(),
    criticalCount,
    attentionCount,
    stableCount,
  }
}

export async function mockFetchGrassrootsMonitor(): Promise<GrassrootsMonitorOverview> {
  await mockDelay(200)
  return {
    institutions: INSTITUTIONS.map((i) => ({ ...i })),
    vitals: VITALS.map((v) => ({ ...v })),
    stats: buildStats(),
  }
}

/** 体征微抖动（远程监护轮询时调）。 */
export function tickGrassrootsVitals(rows: RemoteVitalRow[]): RemoteVitalRow[] {
  return rows.map((row) => ({
    ...row,
    hr:
      row.hr === null
        ? null
        : Math.max(40, Math.min(180, row.hr + Math.round((Math.random() - 0.5) * 4))),
    spo2:
      row.spo2 === null
        ? null
        : Math.max(70, Math.min(100, row.spo2 + Math.round((Math.random() - 0.5) * 2))),
    rr:
      row.rr === null
        ? null
        : Math.max(8, Math.min(35, row.rr + Math.round((Math.random() - 0.5) * 2))),
  }))
}

/** 床位监护 / 患者档案共用的体征值。 */
export interface GrassrootsVitalSign {
  hr: number
  spo2: number
  rr: number
  temp: number
  nibp: string
}

/** 生命体征时序采样点（演示数据）。 */
export interface GrassrootsVitalTrendPoint {
  measuredAt: string
  hr: number
  spo2: number
  rr: number
  temp: number
}

/** 护理、用药等记录条目（档案与监护弹窗共用）。 */
export interface GrassrootsRecordItem {
  id: string
  /** 记录时间（ISO 字符串） */
  time: string
  content: string
  operator?: string
}

/** 床位监护弹窗数据：患者信息 + 实时体征 + 四类记录。 */
export interface GrassrootsBedMonitor {
  patientName: string
  gender: Gender
  age: number
  institutionName: string
  departmentName: string
  bedNo: string
  admittedAt: string
  severity: Severity
  diagnosis: string
  vitals: GrassrootsVitalSign
  /** 床旁摄像头（来自设备台账 CAMERA 类型，playUrl 短时效现签） */
  camera: {
    cameraId: string
    cameraName: string
    online: boolean
    playUrl: string
    expireAt: string
  }
  /** 护理记录 */
  nursingRecords: GrassrootsRecordItem[]
  /** 体位异动 */
  positionEvents: GrassrootsRecordItem[]
  /** 用药记录 */
  medicationRecords: GrassrootsRecordItem[]
  /** 输血记录 */
  transfusionRecords: GrassrootsRecordItem[]
}

/** 档案中的分类记录页签。 */
export type ArchiveTabKey =
  'nursing' | 'medication' | 'exam' | 'transfusion' | 'treatment' | 'catheter' | 'assist'

/** 患者档案弹窗数据：基本资料 + 病情概览 + 评分变动 + 分类记录。 */
export interface GrassrootsArchive {
  patientName: string
  gender: Gender
  age: number
  phone: string
  /** 过敏药物 / 输血反应史 */
  allergyNote: string
  institutionName: string
  departmentName: string
  bedNo: string
  admittedAt: string
  severity: Severity
  /** 病情概览 */
  overview: string
  vitals: GrassrootsVitalSign
  /** 相关评分变动（NEWS） */
  scoreChanges: Array<{ id: string; time: string; score: number; note: string }>
  sections: Record<ArchiveTabKey, GrassrootsRecordItem[]>
}

interface FeedDetailSeed {
  patientName: string
  gender: Gender
  age: number
  departmentName: string
  bedNo: string
  severity: Severity
  diagnosis: string
  vitals: GrassrootsVitalSign
  phone: string
  allergyNote: string
  admittedAt: string
  overview: string
}

const FEED_SEEDS: Record<string, FeedDetailSeed> = {
  'feed-01': {
    patientName: '冯建军',
    gender: 'male',
    age: 54,
    departmentName: 'ICU科',
    bedNo: '观察床 1',
    severity: 'CRITICAL',
    diagnosis: '远程监护 · 主动触发需急诊转诊',
    vitals: { hr: 102, spo2: 94, rr: 22, temp: 37, nibp: '168/98' },
    phone: '13981234567',
    allergyNote: '青霉素过敏 · 无输血反应史',
    admittedAt: '2026-10-22T08:30:00',
    overview:
      '患者因胸闷伴双下肢水肿 3 天入院，既往高血压 10 年、2 型糖尿病 5 年。今晨远程查房提示心率增快、血压升高，已通知上级医院评估急诊转诊。',
  },
  'feed-02': {
    patientName: '吴明涛',
    gender: 'male',
    age: 55,
    departmentName: 'ICU科',
    bedNo: '观察床 2',
    severity: 'STABLE',
    diagnosis: '重症肺炎恢复期',
    vitals: { hr: 88, spo2: 95, rr: 18, temp: 37, nibp: '124/76' },
    phone: '13871230099',
    allergyNote: '无已知过敏 · 无输血反应史',
    admittedAt: '2026-10-20T14:10:00',
    overview: '患者肺炎恢复期，体温渐退，氧合改善，继续抗感染治疗并远程监护。',
  },
  'feed-03': {
    patientName: '吴明超',
    gender: 'male',
    age: 33,
    departmentName: 'ICU科',
    bedNo: '观察床 3',
    severity: 'ATTENTION',
    diagnosis: '先天性心脏病术后监护',
    vitals: { hr: 118, spo2: 92, rr: 24, temp: 37, nibp: '152/96' },
    phone: '13700981122',
    allergyNote: '磺胺类药物过敏 · 无输血反应史',
    admittedAt: '2026-10-22T07:05:00',
    overview: '先心术后转基层康复，心率偏快、血压偏高，已同步上级医院心外科远程随访。',
  },
}

/** 同一患者出现在多路视频时复用同一份种子数据。 */
FEED_SEEDS['feed-04'] = { ...FEED_SEEDS['feed-01'], bedNo: '观察床 4' }

/** 未配置详情的视频源使用通用演示患者。 */
const DEFAULT_SEED: FeedDetailSeed = {
  patientName: '演示患者01',
  gender: 'male',
  age: 58,
  departmentName: 'ICU科',
  bedNo: 'DEMO-001',
  severity: 'STABLE',
  diagnosis: '术后恢复期远程监护',
  vitals: { hr: 82, spo2: 96, rr: 18, temp: 36, nibp: '110/65' },
  phone: '13800000001',
  allergyNote: '无已知过敏 · 无输血反应史',
  admittedAt: '2026-06-24T23:20:08',
  overview: '患者术后恢复良好，生命体征平稳，继续基层远程监护观察。',
}

function seedOf(feedId: string): FeedDetailSeed {
  return FEED_SEEDS[sessionSeedKey(feedId)] ?? DEFAULT_SEED
}

/** 视频会话 ID 与演示种子/机构对照。101—104 对应原演示视频源。 */
const MONITOR_SESSION_SEED_MAP: Record<string, string> = {
  '101': 'feed-01',
  '102': 'feed-02',
  '103': 'feed-03',
  '104': 'feed-04',
}

function sessionSeedKey(feedId: string): string {
  return MONITOR_SESSION_SEED_MAP[feedId] ?? feedId
}

function institutionOf(feedId: string): string {
  const seedKey = sessionSeedKey(feedId)
  const institutionName: Record<string, string> = {
    'feed-01': '威远县界牌镇卫生院',
    'feed-02': '威远县越溪镇卫生院',
    'feed-03': '威远县界牌镇卫生院',
    'feed-04': '威远县越溪镇卫生院',
  }
  return institutionName[seedKey] ?? '威远县人民医院'
}

const NURSING_RECORDS: GrassrootsRecordItem[] = [
  {
    id: 'nr-1',
    time: '2026-10-22T08:30:00',
    content: '巡视病房，患者神志清楚，生命体征平稳，继续心电监护。',
    operator: '护士 李芳',
  },
  {
    id: 'nr-2',
    time: '2026-10-22T10:00:00',
    content: '遵医嘱鼻导管吸氧 3L/min，血氧饱和度回升至 95%。',
    operator: '护士 李芳',
  },
  {
    id: 'nr-3',
    time: '2026-10-22T14:00:00',
    content: '协助患者翻身叩背，指导有效咳嗽排痰。',
    operator: '护士 王雨',
  },
  {
    id: 'nr-4',
    time: '2026-10-22T20:00:00',
    content: '夜间巡视，患者入睡，监护数据无异常。',
    operator: '护士 陈晓',
  },
]

const POSITION_EVENTS: GrassrootsRecordItem[] = [
  {
    id: 'pe-1',
    time: '2026-10-22T09:15:00',
    content: '由半卧位调整为端坐位，诉胸闷稍缓解。',
    operator: '护士 李芳',
  },
  {
    id: 'pe-2',
    time: '2026-10-22T11:40:00',
    content: '自主翻身一次，骶尾部皮肤完整。',
    operator: '系统记录',
  },
  {
    id: 'pe-3',
    time: '2026-10-22T16:20:00',
    content: '协助更换为左侧卧位，受压部位检查无异常。',
    operator: '护士 王雨',
  },
]

const MEDICATION_RECORDS: GrassrootsRecordItem[] = [
  {
    id: 'mr-1',
    time: '2026-10-22T08:00:00',
    content: '硝苯地平缓释片 20mg 口服，控制血压。',
    operator: '医生 汤民',
  },
  {
    id: 'mr-2',
    time: '2026-10-22T09:00:00',
    content: '头孢呋辛钠 1.5g 静脉滴注，抗感染治疗。',
    operator: '护士 李芳',
  },
  {
    id: 'mr-3',
    time: '2026-10-22T12:00:00',
    content: '二甲双胍 0.5g 口服，监测血糖。',
    operator: '护士 李芳',
  },
  {
    id: 'mr-4',
    time: '2026-10-22T18:00:00',
    content: '低分子肝素 4000IU 皮下注射，遵医嘱执行。',
    operator: '护士 陈晓',
  },
]

const TRANSFUSION_RECORDS: GrassrootsRecordItem[] = [
  {
    id: 'tr-1',
    time: '2026-10-21T09:00:00',
    content: '输血前传染病筛查已完成，结果未见异常。',
    operator: '检验科',
  },
  {
    id: 'tr-2',
    time: '2026-10-21T15:00:00',
    content: '输注红细胞悬液 2U，过程顺利，无输血反应。',
    operator: '护士 王雨',
  },
]

const EXAM_RECORDS: GrassrootsRecordItem[] = [
  {
    id: 'er-1',
    time: '2026-10-22T07:40:00',
    content: '血常规：白细胞 11.2×10⁹/L，中性粒细胞比例升高。',
    operator: '检验科',
  },
  {
    id: 'er-2',
    time: '2026-10-22T08:10:00',
    content: '心电图：窦性心动过速，ST-T 段未见动态改变。',
    operator: '功能科',
  },
  {
    id: 'er-3',
    time: '2026-10-21T16:00:00',
    content: '床旁胸片：双肺纹理增粗，右侧少量胸腔积液。',
    operator: '放射科',
  },
]

const TREATMENT_RECORDS: GrassrootsRecordItem[] = [
  {
    id: 'tm-1',
    time: '2026-10-22T09:30:00',
    content: '远程会诊 1 次，上级医院建议维持当前方案并密切监护。',
    operator: '医生 汤民',
  },
  {
    id: 'tm-2',
    time: '2026-10-22T15:00:00',
    content: '物理降温 1 次，体温降至 37.2℃。',
    operator: '护士 王雨',
  },
  {
    id: 'tm-3',
    time: '2026-10-22T08:00:00',
    content: '持续心电监护、血氧监测中。',
    operator: '系统记录',
  },
]

const CATHETER_RECORDS: GrassrootsRecordItem[] = [
  {
    id: 'cr-1',
    time: '2026-10-22T08:20:00',
    content: '留置针置入（右手背），通畅无渗漏，穿刺点无红肿。',
    operator: '护士 李芳',
  },
  {
    id: 'cr-2',
    time: '2026-10-22T08:25:00',
    content: '鼻导管吸氧 3L/min，管路固定良好。',
    operator: '护士 李芳',
  },
]

const ASSIST_RECORDS: GrassrootsRecordItem[] = [
  {
    id: 'ar-1',
    time: '2026-10-22T10:30:00',
    content: '床旁超声：双下肢未见明显深静脉血栓。',
    operator: '超声科',
  },
  {
    id: 'ar-2',
    time: '2026-10-22T11:00:00',
    content: '24 小时动态血压监测已预约。',
    operator: '功能科',
  },
]

const SCORE_CHANGES: Array<{ id: string; time: string; score: number; note: string }> = [
  { id: 'sc-1', time: '2026-10-22T08:00:00', score: 6, note: '心率增快、血压升高，需重点关注' },
  { id: 'sc-2', time: '2026-10-22T04:00:00', score: 4, note: '血氧偏低，加强吸氧后改善' },
  { id: 'sc-3', time: '2026-10-21T20:00:00', score: 2, note: '入组远程监护，生命体征平稳' },
]

function sectionsOf(feedId: string): Record<ArchiveTabKey, GrassrootsRecordItem[]> {
  void feedId
  return {
    nursing: NURSING_RECORDS,
    medication: MEDICATION_RECORDS,
    exam: EXAM_RECORDS,
    transfusion: TRANSFUSION_RECORDS,
    treatment: TREATMENT_RECORDS,
    catheter: CATHETER_RECORDS,
    assist: ASSIST_RECORDS,
  }
}

/** 床位监护弹窗：患者信息 + 实时体征 + 护理 / 体位 / 用药 / 输血记录。 */
export async function mockFetchGrassrootsBedMonitor(feedId: string): Promise<GrassrootsBedMonitor> {
  await mockDelay(240)
  const seed = seedOf(feedId)
  return {
    patientName: seed.patientName,
    gender: seed.gender,
    age: seed.age,
    institutionName: institutionOf(feedId),
    departmentName: seed.departmentName,
    bedNo: seed.bedNo,
    admittedAt: seed.admittedAt,
    severity: seed.severity,
    diagnosis: seed.diagnosis,
    vitals: { ...seed.vitals },
    camera: {
      cameraId: `cam-${sessionSeedKey(feedId)}`,
      cameraName: `${seed.bedNo} 床旁摄像头`,
      online: true,
      playUrl: `https://demo.huaxi.local/live/${sessionSeedKey(feedId)}/index.m3u8`,
      expireAt: new Date(Date.now() + 10 * 60 * 1000).toISOString(),
    },
    nursingRecords: NURSING_RECORDS.map((item) => ({ ...item })),
    positionEvents: POSITION_EVENTS.map((item) => ({ ...item })),
    medicationRecords: MEDICATION_RECORDS.map((item) => ({ ...item })),
    transfusionRecords: TRANSFUSION_RECORDS.map((item) => ({ ...item })),
  }
}

/** 患者档案弹窗：基本资料 + 病情概览 + 评分变动 + 分类记录。 */
export async function mockFetchGrassrootsArchive(feedId: string): Promise<GrassrootsArchive> {
  await mockDelay(240)
  const seed = seedOf(feedId)
  return {
    patientName: seed.patientName,
    gender: seed.gender,
    age: seed.age,
    phone: seed.phone,
    allergyNote: seed.allergyNote,
    institutionName: institutionOf(feedId),
    departmentName: seed.departmentName,
    bedNo: seed.bedNo,
    admittedAt: seed.admittedAt,
    severity: seed.severity,
    overview: seed.overview,
    vitals: { ...seed.vitals },
    scoreChanges: SCORE_CHANGES.map((item) => ({ ...item })),
    sections: sectionsOf(feedId),
  }
}

/** 体征时序：按 10 分钟间隔生成近 4 小时的演示趋势。 */
export async function mockFetchGrassrootsVitalSeries(
  feedId: string,
): Promise<GrassrootsVitalTrendPoint[]> {
  await mockDelay(250)
  const seed = seedOf(feedId)
  const count = 24
  const step = 10 * 60 * 1000
  const now = Date.now()
  const points: GrassrootsVitalTrendPoint[] = []
  for (let i = count - 1; i >= 0; i--) {
    const t = now - i * step
    points.push({
      measuredAt: new Date(t).toISOString(),
      hr: Math.round(seed.vitals.hr + Math.sin(i * 0.6) * 9),
      spo2: Math.round(seed.vitals.spo2 + Math.cos(i * 0.5) * 2),
      rr: Math.round(seed.vitals.rr + Math.sin(i * 0.4) * 3),
      temp: Number((seed.vitals.temp + Math.sin(i * 0.3) * 0.3).toFixed(1)),
    })
  }
  return points
}
