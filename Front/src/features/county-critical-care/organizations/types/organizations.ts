export type OrgLevel = 'PRIMARY' | 'SECONDARY' | 'TERTIARY'

export type OrgVerifyStatus = 'VERIFIED' | 'PENDING' | 'REJECTED'

export type CooperationType = 'CONSULTATION' | 'TRANSFER' | 'TRAINING' | 'SUPPORT'

export type DepartmentStatus = 'ENABLED' | 'DISABLED'

export type MemberStatus = 'ACTIVE' | 'INACTIVE'

export interface OrgRow {
  id: string
  name: string
  shortName: string
  level: OrgLevel
  location: string
  online: boolean
  verifyStatus: OrgVerifyStatus
}

export interface OrgDetail extends OrgRow {
  code: string
  address: string
  contactName: string
  contactPhone: string
  bedCount: number
  description: string
  createdAt: string
}

export interface OrgUpdatePayload {
  name: string
  shortName: string
  level: OrgLevel
  location: string
  address: string
  contactName: string
  contactPhone: string
  bedCount: number
  description: string
  online: boolean
}

/** 新增机构入参：在线状态不作为登记字段（接入后产生），核实状态默认待核实 */
export interface OrgCreatePayload {
  name: string
  shortName: string
  level: OrgLevel
  location: string
  address: string
  contactName: string
  contactPhone: string
  bedCount: number
  description: string
}

export interface OrgDepartment {
  id: string
  orgId: string
  name: string
  chief: string
  memberCount: number
  qualification: string
  remark: string
  status: DepartmentStatus
  createdAt: string
}

export interface OrgDepartmentPayload {
  name: string
  chief: string
  memberCount: number
  qualification: string
  remark: string
  status: DepartmentStatus
}

export interface OrgMember {
  id: string
  orgId: string
  departmentId: string
  departmentName: string
  name: string
  title: string
  phone: string
  joinedAt: string
  status: MemberStatus
  /** 是否为会诊专家（科主任及以上） */
  isExpert: boolean
}

export interface OrgCooperationRecord {
  id: string
  orgId: string
  type: CooperationType
  partnerOrg: string
  time: string
  summary: string
  cases?: number
}

export interface OrgQuery {
  keyword: string
  level: OrgLevel | ''
  verifyStatus: OrgVerifyStatus | ''
  pageNum: number
  pageSize: number
}

export interface OrgDepartmentQuery {
  orgId: string
  keyword: string
  status: DepartmentStatus | ''
  pageNum: number
  pageSize: number
}

/** 成员专家筛选：'' 全部 / YES 仅专家 / NO 非专家 */
export type ExpertFilter = '' | 'YES' | 'NO'

export interface OrgMemberQuery {
  orgId: string
  keyword: string
  status: MemberStatus | ''
  expert: ExpertFilter
  pageNum: number
  pageSize: number
}

export interface OrgRecordQuery {
  orgId: string
  type: CooperationType | ''
  pageNum: number
  pageSize: number
}
