import type { Component } from 'vue'

export type RegisterChannel = 'scene' | 'sync'

export type RegisterGender = 'male' | 'female'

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
}

export interface ChannelOption {
  value: RegisterChannel
  label: string
  icon: Component
}

export interface RegisterResult {
  patientNo: string
  name: string
}
