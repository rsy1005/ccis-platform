import type {
  DictItemPayload,
  DictItemRow,
  DictTypeRow,
} from '@/features/system-config/dict-settings/types/dict-setting'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 基础设置演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */

const TYPES: DictTypeRow[] = [
  {
    id: 'dt-doctor',
    code: 'doctor_position',
    name: '医生职位',
    remark: '医师职称序列',
    itemCount: 5,
  },
  {
    id: 'dt-nurse',
    code: 'nurse_position',
    name: '护士职位',
    remark: '护理职称序列',
    itemCount: 5,
  },
  {
    id: 'dt-practice',
    code: 'practice_category',
    name: '执业类别',
    remark: '医师执业注册类别',
    itemCount: 5,
  },
  {
    id: 'dt-dept',
    code: 'department_type',
    name: '科室类型',
    remark: '医院科室分类',
    itemCount: 4,
  },
  {
    id: 'dt-bed',
    code: 'bed_status',
    name: '床位状态',
    remark: '床位占用与清洁状态',
    itemCount: 4,
  },
  {
    id: 'dt-permission',
    code: 'user_permission',
    name: '用户权限',
    remark: '账号角色与权限划分',
    itemCount: 7,
  },
  {
    id: 'dt-news',
    code: 'news_score_rule',
    name: 'NEWS 评分规则',
    remark: '国家早期预警评分，每项 0-3 分',
    itemCount: 6,
  },
  {
    id: 'dt-qc',
    code: 'qc_rule',
    name: '质控规则',
    remark: '医疗质控指标与整改规则',
    itemCount: 5,
  },
]

const ITEMS: Record<string, DictItemRow[]> = {
  doctor_position: [
    { id: 1, label: '主任医师', value: '正高级', color: '', sort: 1, enabled: true },
    { id: 2, label: '副主任医师', value: '副高级', color: '', sort: 2, enabled: true },
    { id: 3, label: '主治医师', value: '中级', color: '', sort: 3, enabled: true },
    { id: 4, label: '住院医师', value: '初级', color: '', sort: 4, enabled: true },
    { id: 5, label: '规培医师', value: '规培', color: '', sort: 5, enabled: true },
  ],
  nurse_position: [
    { id: 11, label: '主任护师', value: '正高级', color: '', sort: 1, enabled: true },
    { id: 12, label: '副主任护师', value: '副高级', color: '', sort: 2, enabled: true },
    { id: 13, label: '主管护师', value: '中级', color: '', sort: 3, enabled: true },
    { id: 14, label: '护师', value: '初级（师）', color: '', sort: 4, enabled: true },
    { id: 15, label: '护士', value: '初级（士）', color: '', sort: 5, enabled: true },
  ],
  practice_category: [
    { id: 16, label: '临床', value: '西医临床', color: '', sort: 1, enabled: true },
    { id: 17, label: '中医', value: '中医临床', color: '', sort: 2, enabled: true },
    { id: 18, label: '中西医结合', value: '中西医结合', color: '', sort: 3, enabled: true },
    { id: 19, label: '口腔', value: '口腔医学', color: '', sort: 4, enabled: true },
    { id: 20, label: '公共卫生', value: '公共卫生', color: '', sort: 5, enabled: true },
  ],
  department_type: [
    { id: 51, label: '临床科室', value: '患者诊疗', color: '', sort: 1, enabled: true },
    { id: 52, label: '医技科室', value: '检查检验', color: '', sort: 2, enabled: true },
    { id: 53, label: '职能科室', value: '行政职能', color: '', sort: 3, enabled: true },
    { id: 54, label: '后勤保障科室', value: '后勤服务', color: '', sort: 4, enabled: true },
  ],
  bed_status: [
    { id: 61, label: '已占用', value: '患者使用中', color: 'green', sort: 1, enabled: true },
    { id: 62, label: '待清洁', value: '出院待整理', color: 'orange', sort: 2, enabled: true },
    { id: 63, label: '维护中', value: '设备检修', color: 'purple', sort: 3, enabled: true },
    { id: 64, label: '空床', value: '可收治患者', color: 'gray', sort: 4, enabled: true },
  ],
  user_permission: [
    {
      id: 21,
      label: '系统管理员',
      value: '全部权限',
      color: 'red',
      sort: 1,
      enabled: true,
      remark: '拥有系统全部功能与配置权限',
    },
    {
      id: 22,
      label: '医务管理员',
      value: '医务权限',
      color: 'orange',
      sort: 2,
      enabled: true,
      remark: '负责医务流程、质控整改与统计',
    },
    {
      id: 23,
      label: '质控员',
      value: '质控权限',
      color: 'orange',
      sort: 3,
      enabled: true,
      remark: '负责质控查看、评分与整改跟踪',
    },
    {
      id: 24,
      label: '调度员',
      value: '调度权限',
      color: 'blue',
      sort: 4,
      enabled: true,
      remark: '负责急救调度、事件与车辆管理',
    },
    {
      id: 25,
      label: '医生',
      value: '诊疗权限',
      color: 'green',
      sort: 5,
      enabled: true,
      remark: '负责患者诊疗、会诊与病历',
    },
    {
      id: 26,
      label: '护士',
      value: '护理权限',
      color: 'green',
      sort: 6,
      enabled: true,
      remark: '负责护理记录与体征采集',
    },
    {
      id: 27,
      label: '只读访客',
      value: '只读权限',
      color: 'gray',
      sort: 7,
      enabled: true,
      remark: '仅可查看，不可编辑与导出',
    },
  ],
  news_score_rule: [
    {
      id: 31,
      label: '呼吸频率',
      value: '12-20 次/分',
      color: '',
      sort: 1,
      enabled: true,
      remark: '0 分 12-20 次/分；1 分 9-11；2 分 21-24；3 分 ≤8 或 ≥25',
    },
    {
      id: 32,
      label: '血氧饱和度',
      value: '96% 及以上',
      color: '',
      sort: 2,
      enabled: true,
      remark: '0 分 ≥96%；1 分 94%-95%；2 分 92%-93%；3 分 ≤91%',
    },
    {
      id: 33,
      label: '体温',
      value: '36.1-38.0℃',
      color: '',
      sort: 3,
      enabled: true,
      remark: '0 分 36.1-38.0℃；1 分 35.1-36.0 或 38.1-39.0；2 分 ≥39.1；3 分 ≤35.0',
    },
    {
      id: 34,
      label: '收缩压',
      value: '111-219 mmHg',
      color: '',
      sort: 4,
      enabled: true,
      remark: '0 分 111-219 mmHg；1 分 101-110；2 分 91-100；3 分 ≤90 或 ≥220',
    },
    {
      id: 35,
      label: '心率',
      value: '51-90 次/分',
      color: '',
      sort: 5,
      enabled: true,
      remark: '0 分 51-90 次/分；1 分 41-50 或 91-110；2 分 111-130；3 分 ≤40 或 ≥131',
    },
    {
      id: 36,
      label: '意识水平',
      value: '清醒',
      color: '',
      sort: 6,
      enabled: true,
      remark: '0 分 清醒；3 分 对声音、疼痛或无反应',
    },
  ],
  qc_rule: [
    {
      id: 41,
      label: '病历书写及时率',
      value: '不低于 95%',
      color: '',
      sort: 1,
      enabled: true,
      remark: '入院记录 24 小时内完成，及时率不低于 95%',
    },
    {
      id: 42,
      label: '危急值报告及时率',
      value: '100%',
      color: 'red',
      sort: 2,
      enabled: true,
      remark: '危急值 10 分钟内报告，及时率要求 100%',
    },
    {
      id: 43,
      label: '急诊会诊到位及时率',
      value: '不低于 90%',
      color: 'orange',
      sort: 3,
      enabled: true,
      remark: '急诊会诊 30 分钟内到位，及时率不低于 90%',
    },
    {
      id: 44,
      label: '抗菌药物使用强度',
      value: '不超过 40',
      color: '',
      sort: 4,
      enabled: true,
      remark: '抗菌药物使用强度（限定日剂量）不超过 40',
    },
    {
      id: 45,
      label: '处方合格率',
      value: '不低于 98%',
      color: 'green',
      sort: 5,
      enabled: true,
      remark: '处方合格率不低于 98%，不合格处方 3 日内整改',
    },
  ],
}

let nextItemId = 1000

function syncCount(code: string) {
  const type = TYPES.find((item) => item.code === code)
  if (type) {
    type.itemCount = (ITEMS[code] ?? []).length
  }
}

export async function mockFetchDictTypes(): Promise<DictTypeRow[]> {
  await mockDelay(200)
  return TYPES.map((item) => ({ ...item }))
}

export async function mockFetchDictItems(code: string): Promise<DictItemRow[]> {
  await mockDelay(200)
  return (ITEMS[code] ?? []).map((item) => ({ ...item }))
}

export async function mockSaveDictItem(
  code: string,
  payload: DictItemPayload,
): Promise<DictItemRow> {
  await mockDelay(300)
  const list = ITEMS[code] ?? []
  if (payload.id !== undefined) {
    const index = list.findIndex((item) => item.id === payload.id)
    if (index === -1) {
      throw new Error('该条目已被删除，请刷新后重试。')
    }
    list[index] = { ...payload, id: payload.id }
    syncCount(code)
    return { ...list[index] }
  }
  const created: DictItemRow = { ...payload, id: nextItemId++ }
  list.push(created)
  syncCount(code)
  return { ...created }
}

export async function mockDeleteDictItem(code: string, id: number): Promise<void> {
  await mockDelay(300)
  const list = ITEMS[code] ?? []
  const index = list.findIndex((item) => item.id === id)
  if (index === -1) {
    throw new Error('该条目已被删除，请刷新后重试。')
  }
  list.splice(index, 1)
  syncCount(code)
}
