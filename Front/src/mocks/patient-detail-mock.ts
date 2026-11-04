import type {
  CaseRecord,
  ConsultationOpinion,
  DispatchRecord,
  ExaminationRecord,
  MedicationRecord,
  NewsLevel,
  NewsRecord,
  NursingRecord,
  PatientDetail,
  PatientScore,
  PatientSummary,
  PatientVitalSigns,
  PendingItem,
  PrehospitalRecordDetail,
  PrehospitalRecordListItem,
  PrehospitalRecordPage,
  PrehospitalRecordQuery,
  ReferralRecord,
  TreatmentRecord,
  VitalSignsPoint,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { mockDelay } from '@/mocks/mock-delay'
import { findRegisteredProfile, mockPatientList } from '@/mocks/patient-mock'
import { findWarningPatient } from '@/mocks/warning-patient-mock'
import { formatDate } from '@/utils/format-date'

/**
 * 患者详情演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
const caseRecords: Record<number, CaseRecord[]> = {
  1: [
    {
      id: 1,
      recordedAt: '2026-10-18T20:10:00',
      category: '预检分诊',
      title: '急诊预检分诊记录',
      content: '患者主诉胸痛、呼吸困难 1 小时，分诊至急诊内科，生命体征平稳。',
      doctorName: '张建国',
    },
    {
      id: 2,
      recordedAt: '2026-10-18T20:32:00',
      category: '病程记录',
      title: '首次病程记录',
      content: '完善心电图与心肌损伤标志物检查，暂予吸氧、心电监护。',
      doctorName: '李明华',
    },
  ],
}

const medicationRecords: Record<number, MedicationRecord[]> = {
  1: [
    {
      id: 1,
      administeredAt: '2026-10-18T20:50:00',
      drugName: '阿司匹林肠溶片',
      dosage: '300mg',
      route: '口服',
      frequency: '单次',
      doctorName: '李明华',
      nurseName: '王芳',
    },
    {
      id: 2,
      administeredAt: '2026-10-18T21:20:00',
      drugName: '硝酸甘油注射液',
      dosage: '5mg',
      route: '静脉泵入',
      frequency: '持续',
      doctorName: '李明华',
      nurseName: '王芳',
    },
    {
      id: 3,
      administeredAt: '2026-10-19T08:00:00',
      drugName: '氯吡格雷片',
      dosage: '75mg',
      route: '口服',
      frequency: '每日一次',
      doctorName: '李明华',
      nurseName: '赵敏',
    },
  ],
}

const nursingRecords: Record<number, NursingRecord[]> = {
  1: [
    {
      id: 1,
      recordedAt: '2026-10-18T20:15:00',
      category: '生命体征',
      content: '体温 36.8℃，心率 96 次/分，血压 138/86 mmHg，SpO₂ 96%。',
      nurseName: '王芳',
    },
    {
      id: 2,
      recordedAt: '2026-10-18T22:00:00',
      category: '基础护理',
      content: '协助患者取半卧位，持续吸氧 3 L/min。',
      nurseName: '王芳',
    },
    {
      id: 3,
      recordedAt: '2026-10-19T06:30:00',
      category: '皮肤护理',
      content: '骶尾部皮肤完好，按时协助翻身。',
      nurseName: '赵敏',
    },
  ],
}

const patientScores: Record<number, PatientScore[]> = {
  1: [
    {
      id: 1,
      scoredAt: '2026-10-18T20:20:00',
      itemName: '格拉斯哥昏迷评分',
      score: '15 分',
      level: '正常',
      scorerName: '王芳',
    },
    {
      id: 2,
      scoredAt: '2026-10-18T20:20:00',
      itemName: '疼痛评分（NRS）',
      score: '6 分',
      level: '中度疼痛',
      scorerName: '王芳',
    },
    {
      id: 3,
      scoredAt: '2026-10-18T20:25:00',
      itemName: '跌倒风险评分',
      score: '45 分',
      level: '高风险',
      scorerName: '赵敏',
    },
    {
      id: 4,
      scoredAt: '2026-10-19T06:30:00',
      itemName: '压疮风险评分（Braden）',
      score: '18 分',
      level: '低风险',
      scorerName: '赵敏',
    },
  ],
}

const referralRecords: Record<number, ReferralRecord[]> = {
  1: [
    {
      id: 1,
      referredAt: '2026-10-18T21:05:00',
      fromOrganization: '威远县人民医院',
      toOrganization: '四川大学华西医院',
      reason: '需进一步行冠脉造影评估',
      status: '已完成',
    },
  ],
}

const dispatchRecords: Record<number, DispatchRecord[]> = {
  1: [
    {
      id: 1,
      dispatchedAt: '2026-10-18T19:40:00',
      plateNo: '川K1201',
      eventNo: 'EVT-20261018-01',
      destination: '四川大学华西医院',
      status: '已送达',
    },
  ],
}

const vitalSignsSamples: Record<number, PatientVitalSigns> = {
  1: {
    temperature: 37,
    heartRate: 96,
    respiratoryRate: 20,
    systolicPressure: 138,
    diastolicPressure: 86,
    oxygenSaturation: 96,
    measuredAt: '2026-10-26T09:40:00',
    source: '多参数监护仪 M-01',
  },
  2: {
    temperature: 36,
    heartRate: 88,
    respiratoryRate: 18,
    systolicPressure: 126,
    diastolicPressure: 78,
    oxygenSaturation: 98,
    measuredAt: '2026-10-26T10:05:00',
    source: '便携式监护仪 P-02',
  },
  3: {
    temperature: 37,
    heartRate: 104,
    respiratoryRate: 24,
    systolicPressure: 142,
    diastolicPressure: 90,
    oxygenSaturation: 93,
    measuredAt: '2026-10-26T10:18:00',
    source: '多参数监护仪 M-03',
  },
}

function hasMeasuredVitalSigns(vitalSigns: PatientVitalSigns) {
  return [
    vitalSigns.temperature,
    vitalSigns.heartRate,
    vitalSigns.respiratoryRate,
    vitalSigns.systolicPressure,
    vitalSigns.diastolicPressure,
    vitalSigns.oxygenSaturation,
  ].some((value) => value !== undefined)
}

export async function mockPatientVitalSigns(id: number): Promise<PatientVitalSigns | null> {
  await mockDelay(250)
  // 登记页创建的患者优先返回登记时录入的体征；未录入时返回空，避免展示演示体征。
  const profile = findRegisteredProfile(id)
  if (profile) {
    return hasMeasuredVitalSigns(profile.vitalSigns) ? { ...profile.vitalSigns } : null
  }
  const sample = vitalSignsSamples[id]
  if (sample) {
    return { ...sample }
  }
  return {
    temperature: 37 + (id % 3),
    heartRate: 78 + (id % 5) * 6,
    respiratoryRate: 18 + (id % 3),
    systolicPressure: 118 + (id % 4) * 8,
    diastolicPressure: 74 + (id % 3) * 4,
    oxygenSaturation: 96 + (id % 2),
    measuredAt: '2026-10-26T10:12:00',
    source: '演示监护设备',
  }
}

/** 登记时填写的症状与情况补充，生成一条院前登记病程，保证详情能回查。 */
function registeredCaseRecord(id: number): CaseRecord | null {
  const profile = findRegisteredProfile(id)
  if (!profile) {
    return null
  }
  const parts = [
    profile.symptoms.length > 0 ? `现场症状：${profile.symptoms.join('、')}` : '',
    profile.note ? `情况补充：${profile.note}` : '',
  ].filter((part) => part.length > 0)
  return {
    id: 1,
    recordedAt: profile.registeredAt,
    category: '院前登记',
    title: '院前登记建档',
    content: parts.join('；') || '院前登记建档，未补充症状与病情描述。',
    doctorName: '院前登记',
  }
}

export async function mockPatientDetail(id: number): Promise<PatientDetail> {
  await mockDelay(300)
  // 先按患者主数据查找；院内预警等页面出现、但不在主数据中的患者回退到预警患者档案
  const patient = (await mockPatientList()).find((row) => row.id === id) ?? findWarningPatient(id)
  if (!patient) {
    throw new Error('患者不存在或已被移除。')
  }
  const registeredRecord = registeredCaseRecord(id)
  return {
    patient,
    caseRecords: [...(registeredRecord ? [registeredRecord] : []), ...(caseRecords[id] ?? [])].map(
      (row) => ({ ...row }),
    ),
    medicationRecords: (medicationRecords[id] ?? []).map((row) => ({ ...row })),
    nursingRecords: (nursingRecords[id] ?? []).map((row) => ({ ...row })),
    patientScores: (patientScores[id] ?? []).map((row) => ({ ...row })),
    referralRecords: (referralRecords[id] ?? []).map((row) => ({ ...row })),
    dispatchRecords: (dispatchRecords[id] ?? []).map((row) => ({ ...row })),
  }
}

const SUMMARY_GENDER = { male: 'MALE', female: 'FEMALE', unknown: 'UNKNOWN' } as const

const SUMMARY_STAGE = {
  pending: 'PENDING',
  received: 'PENDING',
  treating: 'PROCESSING',
  consulting: 'PROCESSING',
  referring: 'PROCESSING',
  transporting: 'PROCESSING',
  discharged: 'DONE',
} as const

const SUMMARY_RISK = { low: 'LOW', medium: 'MEDIUM', high: 'HIGH' } as const

/** 患者统一情况摘要：mock 模式沿用详情演示档案，并按真实接口结构拼出信息块。 */
export async function mockPatientSummary(id: number): Promise<PatientSummary> {
  const detail = await mockPatientDetail(id)
  const { patient } = detail
  const [vitalPoints, latestVital, examRows, treatmentRows, opinionRows, todoRows, newsRows] =
    await Promise.all([
      mockVitalSignsSeries(id),
      mockPatientVitalSigns(id),
      mockExaminationRecords(id),
      mockTreatmentRecords(id),
      mockConsultationOpinions(id),
      mockPendingItems(id),
      mockNewsHistory(id),
    ])
  const latestNews = newsRows[0]

  const todos = todoRows.map((row) => ({
    id: String(row.id),
    item: row.title,
    status: row.level === 'high' ? 'PENDING' : 'PROCESSING',
    dueAt: row.dueAt ?? null,
  }))

  return {
    patientId: String(patient.id),
    patientNo: patient.patientNo,
    name: patient.name,
    gender: SUMMARY_GENDER[patient.gender],
    age: patient.age,
    ageUnit: 'YEAR',
    identityStatus: patient.identityStatus ?? 'FORMAL',
    stage: SUMMARY_STAGE[patient.stage],
    header: {
      chiefComplaint: patient.chiefComplaint || null,
      newsLatest: latestNews?.score ?? null,
      newsRisk: latestNews ? SUMMARY_RISK[latestNews.level] : null,
      riskLevel: latestNews ? SUMMARY_RISK[latestNews.level] : null,
      openTodoCount: todos.length,
    },
    vitalsTrend: {
      windowHours: 24,
      latest: latestVital
        ? {
            measuredAt: latestVital.measuredAt ?? null,
            hr: latestVital.heartRate ?? null,
            rr: latestVital.respiratoryRate ?? null,
            spo2: latestVital.oxygenSaturation ?? null,
            temp: latestVital.temperature ?? null,
            sbp: latestVital.systolicPressure ?? null,
            dbp: latestVital.diastolicPressure ?? null,
          }
        : null,
      series: vitalPoints.map((point) => ({
        time: point.measuredAt,
        hr: point.heartRate ?? null,
        rr: point.respiratoryRate ?? null,
        spo2: point.oxygenSaturation ?? null,
        temp: point.temperature ?? null,
        sbp: point.systolicPressure ?? null,
        dbp: point.diastolicPressure ?? null,
      })),
      newsSeries: [...newsRows].reverse().map((row) => ({ time: row.scoredAt, score: row.score })),
      missingReason: vitalPoints.length === 0 ? 'NO_RECORD' : null,
    },
    blocks: {
      EXAM: {
        items: examRows.map((row) => ({
          id: String(row.id),
          title: row.examName,
          content: row.conclusion || null,
          occurredAt: row.examinedAt,
          sourceSystem: 'LOCAL',
        })),
        truncated: false,
        sources: ['LOCAL'],
      },
      TREATMENT: {
        items: treatmentRows.map((row) => ({
          id: String(row.id),
          title: row.category,
          content: row.content,
          occurredAt: row.treatedAt,
          sourceSystem: 'LOCAL',
        })),
        truncated: false,
        sources: ['LOCAL'],
      },
      OPINION: {
        items: opinionRows.map((row) => ({
          id: String(row.id),
          consultationId: String(row.id),
          content: row.opinion,
          recorderName: row.expertName,
          recordedAt: row.consultedAt,
        })),
        truncated: false,
        sources: ['LOCAL'],
      },
      RISK: { items: [], truncated: false, sources: ['LOCAL'] },
      TODO: { items: todos, truncated: false, sources: ['LOCAL', 'EMR'] },
    },
    sources: ['LOCAL'],
    generatedAt: formatDate(new Date(), 'YYYY-MM-DD HH:mm:ss'),
  }
}

/** ---------- 院前病历 ---------- */

const prehospitalRecords: PrehospitalRecordListItem[] = [
  {
    id: '1',
    recordNo: 'EMR-PRE-20261018-001',
    recordType: '院前急救病历',
    patientId: '1',
    patientName: '小鑫',
    patientType: 'FORMAL',
    eventId: '1',
    formProgress: 'SUBMITTED',
    submitStatus: 'SUBMITTED',
    chiefComplaint: '突发胸痛、大汗 1 小时',
    occurredAt: '2026-10-18 19:05:00',
  },
  {
    id: '2',
    recordNo: 'EMR-PRE-20261018-002',
    recordType: '转运病历',
    patientId: '1',
    patientName: '小鑫',
    patientType: 'FORMAL',
    eventId: '1',
    formProgress: 'IN_PROGRESS',
    submitStatus: 'PENDING',
    chiefComplaint: '拟诊急性冠脉综合征，申请转上级医院',
    occurredAt: '2026-10-18 21:05:00',
  },
]

const prehospitalDetails: Record<string, PrehospitalRecordDetail> = {
  '1': {
    ...prehospitalRecords[0],
    symptomGroup: ['胸痛', '大汗', '恶心'],
    historyGroup: ['高血压', '2 型糖尿病'],
    examGroup: ['神志清楚', '双肺呼吸音清', '心律齐', '心音低钝', '双下肢无水肿'],
    treatmentGroup: ['吸氧 5 L/min', '建立静脉通道', '舌下含服硝酸甘油', '心电监护'],
    course:
      '患者 1 小时前静息状态下突发心前区压榨样疼痛，向左肩放射，伴大汗、恶心。就地吸氧、建立静脉通道并心电监护后转运，途中生命体征平稳。',
    vitalSigns: {
      measuredAt: '2026-10-18 19:18:00',
      hr: 102,
      rr: 22,
      spo2: 94,
      temp: 36.6,
      sbp: 152,
      dbp: 94,
      oxygenTherapy: true,
    },
    newsScore: {
      id: '1',
      totalScore: 7,
      riskLevel: 'HIGH',
      calculatedAt: '2026-10-18 19:20:00',
    },
  },
  '2': {
    ...prehospitalRecords[1],
    symptomGroup: ['胸闷'],
    historyGroup: ['冠心病', '高血压'],
    examGroup: ['半卧位', '心律齐', '剑突下无压痛'],
    treatmentGroup: ['持续心电监护', '静脉泵入硝酸甘油', '转运前家属沟通'],
    course:
      '心电图提示 II、III、aVF 导联 ST 段抬高，心肌损伤标志物升高，拟诊急性下壁心肌梗死，转上级医院行介入治疗。',
    vitalSigns: {
      measuredAt: '2026-10-18 21:12:00',
      hr: 96,
      rr: 20,
      spo2: 96,
      temp: 36.8,
      sbp: 138,
      dbp: 86,
      oxygenTherapy: false,
    },
    newsScore: {
      id: '2',
      totalScore: 5,
      riskLevel: 'MEDIUM',
      calculatedAt: '2026-10-18 21:15:00',
    },
  },
}

export async function mockPrehospitalRecordPage(
  query: PrehospitalRecordQuery = {},
): Promise<PrehospitalRecordPage> {
  await mockDelay(280)
  const pageNum = query.pageNum ?? 1
  const pageSize = query.pageSize ?? 20
  const rows = prehospitalRecords.filter(
    (row) => query.patientId === undefined || row.patientId === String(query.patientId),
  )
  const start = (pageNum - 1) * pageSize
  return {
    pageNum,
    pageSize,
    total: rows.length,
    list: rows.slice(start, start + pageSize).map((row) => ({ ...row })),
  }
}

export async function mockPrehospitalRecordDetail(
  id: string | number,
): Promise<PrehospitalRecordDetail> {
  await mockDelay(200)
  const detail = prehospitalDetails[String(id)]
  if (!detail) {
    throw new Error('院前病历不存在')
  }
  return {
    ...detail,
    symptomGroup: [...detail.symptomGroup],
    historyGroup: [...detail.historyGroup],
    examGroup: [...detail.examGroup],
    treatmentGroup: [...detail.treatmentGroup],
  }
}

/** ---------- 体征时序 ---------- */

export async function mockVitalSignsSeries(id: number): Promise<VitalSignsPoint[]> {
  await mockDelay(280)
  // 登记页创建的患者只展示登记时录入的体征，没有记录时返回空，不生成演示波型。
  const profile = findRegisteredProfile(id)
  if (profile) {
    if (!hasMeasuredVitalSigns(profile.vitalSigns)) {
      return []
    }
    const vitals = profile.vitalSigns
    return [
      {
        measuredAt: vitals.measuredAt ?? profile.registeredAt,
        temperature: vitals.temperature,
        heartRate: vitals.heartRate,
        respiratoryRate: vitals.respiratoryRate,
        systolicPressure: vitals.systolicPressure,
        diastolicPressure: vitals.diastolicPressure,
        oxygenSaturation: vitals.oxygenSaturation,
      },
    ]
  }
  const points: VitalSignsPoint[] = []
  const baseTime = new Date('2026-10-26T10:00:00').getTime()
  const HOUR = 60 * 60 * 1000
  // 确定性伪随机，保证同一患者每次展示一致
  const jitter = (index: number, salt: number) =>
    Math.sin(index * 12.9898 + id * 78.233 + salt * 38) * 0.5
  for (let index = 11; index >= 0; index -= 1) {
    const wave = Math.sin((index / 11) * Math.PI * 1.5 + id)
    const drift = (11 - index) / 11
    points.push({
      measuredAt: new Date(baseTime - index * 2 * HOUR).toISOString(),
      temperature: Math.round(37 + drift + jitter(index, 1)),
      heartRate: Math.round(82 + wave * 12 + drift * 14 + jitter(index, 2) * 6),
      respiratoryRate: Math.round(17 + wave * 3 + drift * 5 + jitter(index, 3) * 2),
      systolicPressure: Math.round(124 + wave * 10 + drift * 16 + jitter(index, 4) * 8),
      diastolicPressure: Math.round(76 + wave * 5 + drift * 10 + jitter(index, 5) * 5),
      oxygenSaturation: Math.round(97 - drift * 4 + jitter(index, 6) * 2),
    })
  }
  return points
}

/** ---------- NEWS 历史 ---------- */

function newsLevelOf(score: number): NewsLevel {
  if (score >= 7) {
    return 'high'
  }
  if (score >= 5) {
    return 'medium'
  }
  return 'low'
}

const newsHistories: Record<number, Array<Omit<NewsRecord, 'level'>>> = {
  1: [
    {
      id: 1,
      scoredAt: '2026-10-26T10:05:00',
      score: 5,
      scorerName: '王芳',
      note: '心率 96 次/分、呼吸 20 次/分，SpO₂ 96%，较前次评分升高，已通知医生。',
    },
    {
      id: 2,
      scoredAt: '2026-10-26T06:00:00',
      score: 3,
      scorerName: '王芳',
      note: '生命体征平稳，继续常规监护。',
    },
    {
      id: 3,
      scoredAt: '2026-10-26T02:00:00',
      score: 4,
      scorerName: '赵敏',
      note: '夜间心率增快，吸氧下 SpO₂ 95%，加密监测频次。',
    },
    {
      id: 4,
      scoredAt: '2026-10-25T22:00:00',
      score: 6,
      scorerName: '赵敏',
      note: 'SpO₂ 降至 92%，调整氧流量后复评，建议报请值班医师查看。',
    },
    {
      id: 5,
      scoredAt: '2026-10-25T18:00:00',
      score: 2,
      scorerName: '王芳',
      note: '各项指标大致正常，维持目前治疗。',
    },
  ],
  1001: [
    {
      id: 1,
      scoredAt: '2026-10-29T09:15:00',
      score: 6,
      scorerName: '王芳',
      note: '胸痛伴大汗，心率 108 次/分，SpO₂ 94%，已通知主管医生并复查心电图。',
    },
    {
      id: 2,
      scoredAt: '2026-10-29T07:40:00',
      score: 4,
      scorerName: '赵敏',
      note: '主诉胸痛较前缓解，生命体征尚平稳，继续心电监护。',
    },
    {
      id: 3,
      scoredAt: '2026-10-29T05:20:00',
      score: 3,
      scorerName: '赵敏',
      note: '夜间生命体征平稳，维持现有治疗。',
    },
  ],
  1002: [
    {
      id: 1,
      scoredAt: '2026-10-29T08:30:00',
      score: 8,
      scorerName: '王芳',
      note: '呼吸困难加重，呼吸 28 次/分，SpO₂ 89%，已调整为高流量氧疗并报请医师。',
    },
    {
      id: 2,
      scoredAt: '2026-10-29T06:10:00',
      score: 6,
      scorerName: '赵敏',
      note: '吸氧下 SpO₂ 92%，呼吸频率增快，加密监测频次。',
    },
  ],
  1009: [
    {
      id: 1,
      scoredAt: '2026-10-29T10:05:00',
      score: 7,
      scorerName: '王芳',
      note: '车载血氧持续偏低，SpO₂ 90%，已加大氧流量并通知接收科室。',
    },
    {
      id: 2,
      scoredAt: '2026-10-29T09:30:00',
      score: 5,
      scorerName: '王芳',
      note: '转运途中呼吸稍促，SpO₂ 93%，持续心电血氧监护。',
    },
  ],
  1010: [
    {
      id: 1,
      scoredAt: '2026-10-29T11:20:00',
      score: 5,
      scorerName: '赵敏',
      note: '发热伴抽搐后复评，体温 38.6℃，意识恢复，建议儿科会诊。',
    },
    {
      id: 2,
      scoredAt: '2026-10-29T10:40:00',
      score: 7,
      scorerName: '赵敏',
      note: '抽搐发作后 SpO₂ 短暂下降，体温 39.1℃，已予物理降温及吸氧。',
    },
  ],
}

export async function mockNewsHistory(id: number): Promise<NewsRecord[]> {
  await mockDelay(260)
  const history = newsHistories[id]
  if (history) {
    return history.map((row) => ({ ...row, level: newsLevelOf(row.score) }))
  }
  // 其余患者回退：按时间倒序生成一条平稳记录，避免演示页全空
  return [
    {
      id: 1,
      scoredAt: '2026-10-26T10:05:00',
      score: 2,
      level: newsLevelOf(2),
      scorerName: '王芳',
      note: '生命体征平稳，继续常规监护。',
    },
  ]
}

/** ---------- 概览扩展：检查 / 处置 / 会诊意见 / 未完成事项 ---------- */

const examinationRecords: Record<number, ExaminationRecord[]> = {
  1: [
    {
      id: 1,
      examinedAt: '2026-10-26T09:20:00',
      category: '检查',
      examName: '床旁心电图复查',
      departmentName: '急诊心电图室',
      conclusion: '窦性心律，II、III、aVF 导联 ST 段较前回落，提示病情好转。',
      status: '已出报告',
    },
    {
      id: 2,
      examinedAt: '2026-10-26T09:45:00',
      category: '检验',
      examName: '心肌损伤标志物复查',
      departmentName: '检验科',
      conclusion: 'cTnI 1.6 ng/mL（↑），较前次下降，继续动态复查。',
      status: '已出报告',
    },
    {
      id: 3,
      examinedAt: '2026-10-26T10:30:00',
      category: '检查',
      examName: '床旁心脏超声',
      departmentName: '超声科',
      conclusion: '',
      status: '待出报告',
    },
  ],
}

export async function mockExaminationRecords(id: number): Promise<ExaminationRecord[]> {
  await mockDelay(220)
  const records = examinationRecords[id]
  if (records) {
    return records.map((row) => ({ ...row }))
  }
  return [
    {
      id: 1,
      examinedAt: '2026-10-26T09:30:00',
      category: '检验',
      examName: '血常规',
      departmentName: '检验科',
      conclusion: '白细胞计数轻度升高，其余大致正常。',
      status: '已出报告',
    },
  ]
}

const treatmentRecords: Record<number, TreatmentRecord[]> = {
  1: [
    {
      id: 1,
      treatedAt: '2026-10-26T09:10:00',
      category: '氧疗',
      content: '鼻导管吸氧 3 L/min',
      operatorName: '王芳',
      status: '执行中',
    },
    {
      id: 2,
      treatedAt: '2026-10-26T09:12:00',
      category: '监护',
      content: '持续心电、血压、血氧监护',
      operatorName: '王芳',
      status: '执行中',
    },
    {
      id: 3,
      treatedAt: '2026-10-26T08:00:00',
      category: '用药',
      content: '阿司匹林肠溶片 300mg 口服',
      operatorName: '赵敏',
      status: '已完成',
    },
    {
      id: 4,
      treatedAt: '2026-10-26T10:20:00',
      category: '护理',
      content: '协助半卧位，骶尾部皮肤护理',
      operatorName: '赵敏',
      status: '已完成',
    },
  ],
}

export async function mockTreatmentRecords(id: number): Promise<TreatmentRecord[]> {
  await mockDelay(220)
  const records = treatmentRecords[id]
  if (records) {
    return records.map((row) => ({ ...row }))
  }
  return [
    {
      id: 1,
      treatedAt: '2026-10-26T09:00:00',
      category: '氧疗',
      content: '鼻导管吸氧 2 L/min',
      operatorName: '值班护士',
      status: '执行中',
    },
  ]
}

const consultationOpinions: Record<number, ConsultationOpinion[]> = {
  1: [
    {
      id: 1,
      consultedAt: '2026-10-26T09:50:00',
      expertName: '刘洋',
      expertTitle: '主任医师',
      organizationName: '四川大学华西医院',
      departmentName: '心内科',
      opinion:
        '心电图动态演变支持急性冠脉综合征诊断，建议维持双抗与抗凝治疗，加密心肌标志物复查频次，择期行冠脉造影评估。',
    },
    {
      id: 2,
      consultedAt: '2026-10-26T10:40:00',
      expertName: '王建华',
      expertTitle: '副主任医师',
      organizationName: '四川大学华西医院',
      departmentName: '心脏大血管外科',
      opinion: '目前暂无主动脉夹层证据，同意当前保守方案，注意血压管控，必要时复查 CTA。',
    },
  ],
}

export async function mockConsultationOpinions(id: number): Promise<ConsultationOpinion[]> {
  await mockDelay(240)
  const records = consultationOpinions[id]
  if (records) {
    return records.map((row) => ({ ...row }))
  }
  return []
}

const pendingItems: Record<number, PendingItem[]> = {
  1: [
    {
      id: 1,
      title: '复查心肌损伤标志物（4 小时后）',
      category: '检验复查',
      ownerName: '赵敏',
      dueAt: '2026-10-26T14:00:00',
      level: 'high',
    },
    {
      id: 2,
      title: '家属谈话：介入治疗知情同意签字',
      category: '医患沟通',
      ownerName: '李明华',
      dueAt: '2026-10-26T15:00:00',
      level: 'high',
    },
    {
      id: 3,
      title: '导管室排台确认（冠脉造影）',
      category: '手术安排',
      ownerName: '李明华',
      dueAt: '2026-10-26T16:00:00',
      level: 'medium',
    },
    {
      id: 4,
      title: '压疮风险复评（Braden）',
      category: '护理评估',
      ownerName: '赵敏',
      dueAt: '2026-10-27T06:30:00',
      level: 'low',
    },
  ],
}

export async function mockPendingItems(id: number): Promise<PendingItem[]> {
  await mockDelay(200)
  const records = pendingItems[id]
  if (records) {
    return records.map((row) => ({ ...row }))
  }
  return []
}
