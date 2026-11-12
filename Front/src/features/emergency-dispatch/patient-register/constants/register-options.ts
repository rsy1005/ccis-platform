import type { FormItemRule, FormRules } from 'element-plus'
import type {
  ChannelOption,
  RegisterChannel,
  RegisterForm,
} from '@/features/emergency-dispatch/patient-register/types/registration'
import { Location, PhoneFilled } from '@element-plus/icons-vue'
import { requiredText } from '@/constants/validation'

/** 登记渠道选项：现场登记 / 120 同步接入。 */
export const CHANNEL_OPTIONS: ChannelOption[] = [
  { value: 'scene', label: '现场登记', icon: Location },
  { value: 'sync', label: '120 同步接入', icon: PhoneFilled },
]

/** 渠道与路由 hash 的映射，用于刷新后保持所选渠道。 */
export const CHANNEL_HASH: Record<RegisterChannel, string> = {
  scene: '#scene',
  sync: '#sync',
}

/** 常见症状选项。 */
export const SYMPTOM_OPTIONS: string[] = [
  '胸痛',
  '呼吸困难',
  '腹痛',
  '外伤',
  '发热',
  '呕吐',
  '意识障碍',
  '肢体无力',
  '抽搐',
  '无明显不适',
]

/** 120 同步接入 · 接收科室选项（演示数据，接口就绪后改为按机构动态获取）。 */
export const SYNC_DEPARTMENT_OPTIONS: string[] = [
  '急诊科',
  '重症医学科',
  '心内科',
  '呼吸内科',
  '神经内科',
  '普外科',
  '骨科',
]

const optionalMobileRule: FormItemRule = {
  trigger: 'blur',
  validator: (_rule, value: string, callback) => {
    if (!value || /^1\d{10}$/.test(value)) {
      callback()
      return
    }
    callback(new Error('手机号码格式不正确'))
  },
}

/** 登记表单校验规则。临时患者不展示姓名字段（编号系统生成），姓名校验随字段卸载自动跳过。 */
export const REGISTER_RULES: FormRules<RegisterForm> = {
  organizationName: [requiredText('请输入登记机构')],
  name: [requiredText('请输入患者姓名')],
  phone: [optionalMobileRule],
}

/** 120 同步接入校验：来源记录号是接口幂等键，必填；姓名、性别、年龄按接口可空。 */
export const SYNC_REGISTER_RULES: FormRules<RegisterForm> = {
  sourceId: [requiredText('请输入 120 来源记录号')],
}
