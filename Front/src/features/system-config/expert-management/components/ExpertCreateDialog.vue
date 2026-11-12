<script setup lang="ts">
import type { FormInstance, FormItemRule, FormRules } from 'element-plus'
import type { ExpertCreatePayload } from '@/shared/api/expert-management-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { mobileRule, requiredSelect, requiredText } from '@/constants/validation'
import {
  EXPERT_NATIONALITY_OPTIONS,
  EXPERT_REGION_OPTIONS,
} from '@/features/system-config/expert-management/constants/expert-region'
import { EXPERT_TITLE_OPTIONS } from '@/features/system-config/expert-management/constants/expert-title'
import { createExpert } from '@/shared/api/expert-management-api'

interface ExpertCreateForm {
  name: string
  phone: string
  title: string
  dept: string
  hospital: string
  province: string
  city: string
  district: string
  nationality: string
  email: string
  remark: string
  specialty: string
  username: string
  password: string
}

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  created: []
}>()

const EMPTY_FORM: ExpertCreateForm = {
  name: '',
  phone: '',
  title: '',
  dept: '',
  hospital: '',
  province: '',
  city: '',
  district: '',
  nationality: '中国',
  email: '',
  remark: '',
  specialty: '',
  username: '',
  password: '',
}

const formRef = ref<FormInstance>()
const form = ref<ExpertCreateForm>({ ...EMPTY_FORM })

/** 邮箱选填，填写时校验格式。 */
const emailRule: FormItemRule = {
  trigger: 'blur',
  validator: (_rule: unknown, value: string, callback: (error?: Error) => void) => {
    if (value && !/^[\w.%+-]+@[\w.-]+\.[A-Z]{2,}$/i.test(value)) {
      callback(new Error('请输入正确的邮箱格式'))
      return
    }
    callback()
  },
}

const rules: FormRules<ExpertCreateForm> = {
  name: [requiredText('请输入专家姓名')],
  phone: [requiredText('请输入手机号'), mobileRule],
  title: [requiredSelect('请选择职称')],
  username: [
    requiredText('请输入登录账号'),
    {
      trigger: 'blur',
      pattern: /^[a-z]\w{3,19}$/i,
      message: '4-20 位，字母开头，可含数字与下划线',
    },
  ],
  password: [
    requiredText('请输入初始密码'),
    { trigger: 'blur', min: 6, max: 32, message: '密码长度 6-32 位' },
  ],
  email: [emailRule],
}

/** 省市区级联值与 province/city/district 的双向映射。 */
const regionValue = computed<string[]>({
  get: () => [form.value.province, form.value.city, form.value.district].filter(Boolean),
  set: (value) => {
    form.value.province = value[0] ?? ''
    form.value.city = value[1] ?? ''
    form.value.district = value[2] ?? ''
  },
})

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    form.value = { ...EMPTY_FORM }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const payload: ExpertCreatePayload = {
    name: form.value.name.trim(),
    phone: form.value.phone.trim(),
    title: form.value.title,
    dept: form.value.dept.trim(),
    hospital: form.value.hospital.trim(),
    province: form.value.province,
    city: form.value.city,
    district: form.value.district,
    nationality: form.value.nationality,
    email: form.value.email.trim(),
    remark: form.value.remark.trim(),
    specialty: form.value.specialty.trim(),
    username: form.value.username.trim(),
    password: form.value.password,
  }
  await createExpert(payload)
  ElMessage.success('专家已新增并开通账号（演示）')
  emit('created')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="新增专家" width="540px" :close-on-click-modal="false">
    <el-form ref="formRef" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="姓名" prop="name">
        <el-input v-model="form.name" placeholder="请输入专家姓名" clearable />
      </el-form-item>
      <el-form-item label="手机号" prop="phone">
        <el-input v-model="form.phone" placeholder="请输入手机号" clearable />
      </el-form-item>
      <el-form-item label="职称" prop="title">
        <el-select
          v-model="form.title"
          class="expert-create-dialog__field"
          placeholder="请选择职称"
        >
          <el-option
            v-for="item in EXPERT_TITLE_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="科室">
        <el-input v-model="form.dept" placeholder="如 急诊科（选填）" clearable />
      </el-form-item>
      <el-form-item label="所属机构">
        <el-input v-model="form.hospital" placeholder="如 威远县人民医院（选填）" clearable />
      </el-form-item>
      <el-form-item label="省市区">
        <el-cascader
          v-model="regionValue"
          class="expert-create-dialog__field"
          :options="EXPERT_REGION_OPTIONS"
          placeholder="请选择省 / 市 / 区（选填）"
          clearable
        />
      </el-form-item>
      <el-form-item label="国籍">
        <el-select
          v-model="form.nationality"
          class="expert-create-dialog__field"
          placeholder="请选择国籍"
        >
          <el-option
            v-for="item in EXPERT_NATIONALITY_OPTIONS"
            :key="item"
            :label="item"
            :value="item"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="邮箱" prop="email">
        <el-input v-model="form.email" placeholder="如 doctor@meddemo.cn（选填）" clearable />
      </el-form-item>
      <el-form-item label="备注">
        <el-input
          v-model="form.remark"
          type="textarea"
          :rows="2"
          resize="none"
          maxlength="200"
          show-word-limit
          placeholder="会诊要求、注意事项等（选填）"
        />
      </el-form-item>
      <el-form-item label="擅长方向">
        <el-input
          v-model="form.specialty"
          type="textarea"
          :rows="3"
          resize="none"
          placeholder="如 急性创伤、多发伤救治（选填）"
        />
      </el-form-item>
      <el-divider class="expert-create-dialog__divider">登录账号（自动开通）</el-divider>
      <el-form-item label="登录账号" prop="username">
        <el-input v-model="form.username" placeholder="字母开头，4-20 位" clearable />
      </el-form-item>
      <el-form-item label="初始密码" prop="password">
        <el-input
          v-model="form.password"
          type="password"
          show-password
          placeholder="6-32 位，创建后可重置"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleSubmit"> 创建 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.expert-create-dialog__field {
  width: 100%;
}

.expert-create-dialog__divider {
  margin: 4px 0 16px;

  :deep(.el-divider__text) {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}
</style>
