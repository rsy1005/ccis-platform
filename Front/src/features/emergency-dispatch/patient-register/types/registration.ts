import type { Component } from 'vue'

export type RegisterChannel = 'scene' | 'sync'

export type RegisterGender = 'male' | 'female'

/** 患者类型：named 实名患者；temporary 临时患者（编号由系统生成，不采集姓名）。 */
export type RegisterPatientType = 'named' | 'temporary'

/**
 * 登记时录入的生命体征。
 * 当前为演示字段，正式字段以外部生命体征系统对接文档为准。
 */
export interface RegisterVitalSigns {
  temperature?: number
  heartRate?: number
  respiratoryRate?: number
  systolicPressure?: number
  diastolicPressure?: number
  oxygenSaturation?: number
  measuredAt?: string
  source?: string
}

export interface RegisterForm {
  organizationName: string
  departmentName: string
  name: string
  gender: RegisterGender
  age: number | undefined
  phone: string
  symptoms: string[]
  note: string
  vitalSigns: RegisterVitalSigns
  /** 患者类型，默认实名患者。 */
  patientType: RegisterPatientType
  /** 临时患者编号，仅 patientType 为 temporary 时有值，由系统生成。 */
  temporaryNo: string
}

export interface ChannelOption {
  value: RegisterChannel
  label: string
  icon: Component
}

/**
 * 暂存草稿的同步状态。
 * saved：已保存到本机；pending：已提交、等待服务器确认；failed：同步失败，资料仍在本机。
 */
export type RegisterDraftStatus = 'saved' | 'pending' | 'failed'

/** 暂存在本机的登记草稿。结构化业务数据只放 IndexedDB，不写入 localStorage / sessionStorage。 */
export interface RegisterDraft {
  form: RegisterForm
  status: RegisterDraftStatus
  savedAt: string
  errorMessage?: string
}

export interface RegisterResult {
  patientNo: string
  name: string
}
