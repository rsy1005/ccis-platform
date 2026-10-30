import type {
  CaseRecord,
  DispatchRecord,
  MedicationRecord,
  NewsLevel,
  NewsRecord,
  NursingRecord,
  PatientDetail,
  PatientScore,
  PatientVitalSigns,
  PrehospitalRecord,
  ReferralRecord,
  VitalSignsPoint,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { mockDelay } from '@/mocks/mock-delay'
import { mockPatientList } from '@/mocks/patient-mock'
import { findWarningPatient } from '@/mocks/warning-patient-mock'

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

export async function mockPatientVitalSigns(id: number): Promise<PatientVitalSigns> {
  await mockDelay(250)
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

export async function mockPatientDetail(id: number): Promise<PatientDetail> {
  await mockDelay(300)
  // 先按患者主数据查找；院内预警等页面出现、但不在主数据中的患者回退到预警患者档案
  const patient = (await mockPatientList()).find((row) => row.id === id) ?? findWarningPatient(id)
  if (!patient) {
    throw new Error('患者不存在或已被移除。')
  }
  return {
    patient,
    caseRecords: (caseRecords[id] ?? []).map((row) => ({ ...row })),
    medicationRecords: (medicationRecords[id] ?? []).map((row) => ({ ...row })),
    nursingRecords: (nursingRecords[id] ?? []).map((row) => ({ ...row })),
    patientScores: (patientScores[id] ?? []).map((row) => ({ ...row })),
    referralRecords: (referralRecords[id] ?? []).map((row) => ({ ...row })),
    dispatchRecords: (dispatchRecords[id] ?? []).map((row) => ({ ...row })),
  }
}

/** ---------- 院前病历 ---------- */

const prehospitalRecords: Record<number, PrehospitalRecord[]> = {
  1: [
    {
      id: 1,
      eventNo: 'EVT-20261018-01',
      plateNo: '川K1201',
      crewNames: ['陈志强', '刘伟', '王芳'],
      attendedAt: '2026-10-18T19:05:00',
      scene: '威远县严陵镇人民路 32 号家中',
      chiefComplaint: '突发胸痛、大汗 1 小时',
      presentIllness:
        '患者 1 小时前静息状态下突发心前区压榨样疼痛，向左肩放射，伴大汗、恶心，家属呼叫 120 求助。',
      pastHistory: '高血压病史 8 年，2 型糖尿病 5 年，长期口服降压、降糖药物。',
      physicalExam:
        '神志清楚，急性痛苦面容，双肺呼吸音清，心律齐，心音低钝，未闻及杂音，腹软，双下肢无水肿。',
      sceneVitals: 'BP 152/94 mmHg · HR 102 次/分 · RR 22 次/分 · SpO₂ 94% · T 36.6℃',
      treatment: '就地吸氧 5 L/min，建立静脉通道，舌下含服硝酸甘油，心电监护下转运。',
      handoverAt: '2026-10-18T19:52:00',
      destination: '威远县人民医院急诊科',
      handoverDoctor: '张建国',
    },
    {
      id: 2,
      eventNo: 'EVT-20261018-01',
      plateNo: '川K1201',
      crewNames: ['陈志强', '刘伟', '王芳'],
      attendedAt: '2026-10-18T21:05:00',
      scene: '威远县人民医院急诊科',
      chiefComplaint: '拟诊急性冠脉综合征，申请转上级医院',
      presentIllness:
        '心电图提示 II、III、aVF 导联 ST 段抬高，心肌损伤标志物升高，拟诊急性下壁心肌梗死，需转华西医院行介入治疗。',
      pastHistory: '同首次接诊记录。',
      physicalExam: '神志清楚，半卧位，双肺未闻及干湿啰音，心律齐，剑突下无压痛。',
      sceneVitals: 'BP 138/86 mmHg · HR 96 次/分 · RR 20 次/分 · SpO₂ 96% · T 36.8℃',
      treatment: '继续心电监护，静脉泵入硝酸甘油，与家属沟通病情并签字后转运。',
      handoverAt: '2026-10-18T22:10:00',
      destination: '四川大学华西医院',
      handoverDoctor: '李明华',
    },
  ],
}

export async function mockPrehospitalRecords(id: number): Promise<PrehospitalRecord[]> {
  await mockDelay(280)
  const records = prehospitalRecords[id]
  if (records) {
    return records.map((row) => ({ ...row, crewNames: [...row.crewNames] }))
  }
  return []
}

/** ---------- 体征时序 ---------- */

export async function mockVitalSignsSeries(id: number): Promise<VitalSignsPoint[]> {
  await mockDelay(280)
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
