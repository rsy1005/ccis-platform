import { mockDelay } from '@/mocks/mock-delay'

/**
 * 框架演示数据。
 * 字段仅用于把协作机构视图跑通，不能当作正式接口字段。
 */

export interface OrgDepartment {
  id: string
  name: string
  chief: string
  memberCount: number
  qualification: string
  doctors: string[]
}

export interface OrgCollaborationRecord {
  id: string
  type: '远程会诊' | '双向转诊' | '教学培训' | '专家巡诊'
  partnerOrg: string
  time: string
  summary: string
  cases?: number
}

export interface OrgRow {
  id: string
  name: string
  shortName: string
  level: '华西医院' | '地级市医院' | '县级医院' | '镇卫生院' | '村卫生室'
  location: string
  online: boolean
  memberCount: number
  deptCount: number
  departments: OrgDepartment[]
  records: OrgCollaborationRecord[]
}

const ORGANIZATIONS: OrgRow[] = [
  {
    id: 'org-ch',
    name: '德赫村卫生室',
    shortName: '德赫村',
    level: '村卫生室',
    location: '威远县 · 山王镇德赫村',
    online: true,
    memberCount: 6,
    deptCount: 2,
    departments: [
      { id: 'ch-dept-1', name: '全科诊室', chief: '汤明', memberCount: 4, qualification: '已设科室', doctors: ['汤明', '王军', '李芳'] },
      { id: 'ch-dept-2', name: '妇幼保健', chief: '陈丽', memberCount: 2, qualification: '已设科室', doctors: ['陈丽'] },
    ],
    records: [
      { id: 'rec-ch-1', type: '远程会诊', partnerOrg: '华西医院', time: '2026-10-20 15:30', summary: '4 岁男童发热 · 远程指导', cases: 1 },
      { id: 'rec-ch-2', type: '双向转诊', partnerOrg: '威远县医院', time: '2026-10-18 09:12', summary: '转诊肺炎患者至县医院', cases: 1 },
    ],
  },
  {
    id: 'org-qx',
    name: '清溪镇卫生院',
    shortName: '清溪镇',
    level: '镇卫生院',
    location: '威远县 · 清溪镇',
    online: true,
    memberCount: 28,
    deptCount: 5,
    departments: [
      { id: 'qx-dept-1', name: '急诊医学科', chief: '王秀兰', memberCount: 8, qualification: '已设科室', doctors: ['王秀兰', '张桂英', '赵敏'] },
      { id: 'qx-dept-2', name: '综合内科', chief: '李国梁', memberCount: 6, qualification: '已设科室', doctors: ['李国梁', '曹诚俊'] },
      { id: 'qx-dept-3', name: '外科', chief: '刘洪', memberCount: 4, qualification: '已设科室', doctors: ['刘洪'] },
      { id: 'qx-dept-4', name: '妇产科', chief: '孙敏', memberCount: 5, qualification: '已设科室', doctors: ['孙敏', '陈建国'] },
      { id: 'qx-dept-5', name: '中医科', chief: '李雪梅', memberCount: 5, qualification: '已设科室', doctors: ['李雪梅'] },
    ],
    records: [
      { id: 'rec-qx-1', type: '远程会诊', partnerOrg: '华西医院', time: '2026-10-21 10:00', summary: '急性胸痛患者心电图远程判读', cases: 3 },
      { id: 'rec-qx-2', type: '教学培训', partnerOrg: '内江一院', time: '2026-10-19 14:00', summary: '心梗溶栓指南培训', cases: 12 },
      { id: 'rec-qx-3', type: '双向转诊', partnerOrg: '威远县医院', time: '2026-10-22 07:30', summary: '转诊脑卒中患者至县医院卒中单元', cases: 1 },
    ],
  },
  {
    id: 'org-wy',
    name: '威远县人民医院',
    shortName: '威远县医院',
    level: '县级医院',
    location: '内江市 · 威远县',
    online: true,
    memberCount: 186,
    deptCount: 14,
    departments: [
      { id: 'wy-dept-1', name: '急诊科', chief: '冯建军', memberCount: 32, qualification: '已设科室', doctors: ['冯建军', '吴明涛', '赵丽', '周勇', '黄鹏'] },
      { id: 'wy-dept-2', name: '神经内科', chief: '张佳美', memberCount: 18, qualification: '已设科室', doctors: ['张佳美', '刘芳', '陈涛'] },
      { id: 'wy-dept-3', name: '重症医学科', chief: '郭庆南', memberCount: 24, qualification: '已设科室', doctors: ['郭庆南', '李建国', '何秀兰'] },
      { id: 'wy-dept-4', name: '心血管内科', chief: '王志强', memberCount: 16, qualification: '已设科室', doctors: ['王志强', '李明', '赵敏'] },
      { id: 'wy-dept-5', name: '呼吸与危重症科', chief: '周强', memberCount: 14, qualification: '已设科室', doctors: ['周强', '蔡明'] },
      { id: 'wy-dept-6', name: '普通外科', chief: '刘明', memberCount: 16, qualification: '已设科室', doctors: ['刘明', '王磊'] },
      { id: 'wy-dept-7', name: '骨科', chief: '郑浩', memberCount: 12, qualification: '已设科室', doctors: ['郑浩', '吴刚'] },
      { id: 'wy-dept-8', name: '妇科', chief: '王丽', memberCount: 14, qualification: '已设科室', doctors: ['王丽', '陈晓'] },
      { id: 'wy-dept-9', name: '儿科', chief: '孙丽', memberCount: 12, qualification: '已设科室', doctors: ['孙丽', '林楠'] },
      { id: 'wy-dept-10', name: '影像科', chief: '黄伟', memberCount: 10, qualification: '已设科室', doctors: ['黄伟', '钱进'] },
      { id: 'wy-dept-11', name: '检验医学科', chief: '徐明', memberCount: 8, qualification: '已设科室', doctors: ['徐明'] },
      { id: 'wy-dept-12', name: '麻醉科', chief: '杨帆', memberCount: 10, qualification: '已设科室', doctors: ['杨帆'] },
      { id: 'wy-dept-13', name: '药剂科', chief: '马骏', memberCount: 14, qualification: '已设科室', doctors: ['马骏'] },
      { id: 'wy-dept-14', name: '康复医学科', chief: '高峰', memberCount: 10, qualification: '已设科室', doctors: ['高峰'] },
    ],
    records: [
      { id: 'rec-wy-1', type: '专家巡诊', partnerOrg: '华西医院', time: '2026-10-20 09:00', summary: '华西急诊专家周杰教授来院巡诊', cases: 8 },
      { id: 'rec-wy-2', type: '远程会诊', partnerOrg: '华西医院', time: '2026-10-21 16:00', summary: '多学科联合远程会诊 · 多发伤', cases: 1 },
      { id: 'rec-wy-3', type: '教学培训', partnerOrg: '内江一院', time: '2026-10-18 14:30', summary: '急性胰腺炎分级诊疗培训', cases: 16 },
      { id: 'rec-wy-4', type: '双向转诊', partnerOrg: '华西医院', time: '2026-10-22 08:00', summary: '转诊脑外伤患者至华西神经外科', cases: 1 },
      { id: 'rec-wy-5', type: '双向转诊', partnerOrg: '内江一院', time: '2026-10-19 11:20', summary: '转回心内科介入术后患者', cases: 1 },
    ],
  },
  {
    id: 'org-nj1',
    name: '内江市第一人民医院',
    shortName: '内江一院',
    level: '地级市医院',
    location: '内江市 · 市中区',
    online: true,
    memberCount: 320,
    deptCount: 22,
    departments: [
      { id: 'nj1-dept-1', name: '急诊科', chief: '曹诚俊', memberCount: 40, qualification: '已设科室', doctors: ['曹诚俊', '王强', '马晓雯'] },
      { id: 'nj1-dept-2', name: '心血管内科', chief: '魏铭', memberCount: 28, qualification: '已设科室', doctors: ['魏铭', '赵琳'] },
      { id: 'nj1-dept-3', name: '神经内科', chief: '邓勇', memberCount: 22, qualification: '已设科室', doctors: ['邓勇', '郑丽'] },
      { id: 'nj1-dept-4', name: '重症医学科', chief: '周明', memberCount: 36, qualification: '已设科室', doctors: ['周明', '何晓林'] },
    ],
    records: [
      { id: 'rec-nj1-1', type: '双向转诊', partnerOrg: '威远县医院', time: '2026-10-15 10:00', summary: '接收威远县医院转来的急性心梗患者', cases: 2 },
      { id: 'rec-nj1-2', type: '教学培训', partnerOrg: '华西医院', time: '2026-10-10 14:00', summary: '基层医疗培训讲师团', cases: 20 },
    ],
  },
  {
    id: 'org-hx',
    name: '四川大学华西医院',
    shortName: '华西医院',
    level: '华西医院',
    location: '成都市 · 武侯区',
    online: true,
    memberCount: 2600,
    deptCount: 45,
    departments: [
      { id: 'hx-dept-1', name: '急诊科', chief: '周杰', memberCount: 120, qualification: '国家临床重点专科', doctors: ['周杰', '梁鹏', '陈进'] },
      { id: 'hx-dept-2', name: 'ICU', chief: '康焰', memberCount: 180, qualification: '国家临床重点专科', doctors: ['康焰', '王波'] },
      { id: 'hx-dept-3', name: '心血管内科', chief: '陈茂', memberCount: 85, qualification: '国家临床重点专科', doctors: ['陈茂', '黄德嘉'] },
    ],
    records: [],
  },
]

export async function mockFetchOrganizations(): Promise<OrgRow[]> {
  await mockDelay(180)
  return ORGANIZATIONS.map((o) => ({ ...o, departments: o.departments.map((d) => ({ ...d })), records: o.records.map((r) => ({ ...r })) }))
}
