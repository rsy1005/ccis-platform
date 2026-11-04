export type DepartmentType = 'CLINICAL' | 'MEDICAL_TECH' | 'NURSING' | 'ADMIN' | 'OTHER'

export type DepartmentStatus = 'ENABLED' | 'DISABLED'

export interface DepartmentRow {
  id: string
  orgId: string
  orgName: string | null
  name: string
  code: string | null
  type: DepartmentType
  chiefId: string | null
  chiefName: string | null
  isPublic: boolean
  isWorkUnit: boolean
  memberCount: number
  sortNo: number
  status: DepartmentStatus
  createdAt: string
  updatedAt: string
}

export interface DepartmentDetail extends DepartmentRow {
  description: string | null
  version: number
}

export interface DepartmentQuery {
  orgId: string
  keyword: string
  type: DepartmentType | ''
  status: DepartmentStatus | ''
}

export interface DepartmentCreatePayload {
  name: string
  type: DepartmentType
  isPublic: boolean
  isWorkUnit: boolean
  code?: string
  chiefId?: string | null
  sortNo?: number
  description?: string
}

export interface DepartmentUpdatePayload {
  name: string
  type: DepartmentType
  chiefId: string | null
  isPublic: boolean
  isWorkUnit: boolean
  sortNo: number
  description: string
  version: number
}

export interface DepartmentOrgOption {
  id: string
  name: string
}

export interface DepartmentChiefOption {
  id: string
  name: string
}
