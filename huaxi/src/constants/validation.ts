import type { FormItemRule } from 'element-plus'

export function requiredText(message: string): FormItemRule {
  return {
    required: true,
    message,
    trigger: 'blur',
    whitespace: true,
  }
}

export function requiredSelect(message: string): FormItemRule {
  return {
    required: true,
    message,
    trigger: 'change',
  }
}

export const mobileRule: FormItemRule = {
  pattern: /^1\d{10}$/,
  message: '手机号码格式不正确',
  trigger: 'blur',
}

export const emailRule: FormItemRule = {
  type: 'email',
  message: '邮箱格式不正确',
  trigger: 'blur',
}
