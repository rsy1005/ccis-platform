import type { Component } from 'vue'

export type RegisterChannel = 'scene' | 'sync'

export type RegisterGender = 'male' | 'female'

export interface RegisterForm {
  organizationName: string
  departmentName: string
  name: string
  gender: RegisterGender
  age: number | undefined
  phone: string
  symptoms: string[]
  note: string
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
