<script setup lang="ts">
import type { FormInstance, FormItemRule, FormRules } from 'element-plus'
import type { ExpertRow, ExpertUpdatePayload } from '@/shared/api/expert-management-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { mobileRule, requiredSelect, requiredText } from '@/constants/validation'
import {
  EXPERT_NATIONALITY_OPTIONS,
  EXPERT_REGION_OPTIONS,
} from '@/features/system-config/expert-management/constants/expert-region'
import {
  EXPERT_TITLE_OPTIONS,
} from '@/features/system-config/expert-management/constants/expert-title'
import { updateExpert } from '@/shared/api/expert-management-api'

interface ExpertEditForm {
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
}

const props = defineProps<{
  modelValue: boolean
  row: ExpertRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  updated: []
}>()

const formRef = ref<FormInstance>()
const form = ref<ExpertEditForm>({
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
})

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

const rules: FormRules<ExpertEditForm> = {
  name: [requiredText('请输入专家姓名')],
  phone: [requiredText('请输入手机号'), mobileRule],
  title: [requiredSelect('请选择职称')],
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

const expertText = computed(() => {
  const row = props.row
  return row ? `${row.name}（${row.dept || '未分配科室'}）` : ''
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    const row = props.row
    form.value = row
      ? {
          name: row.name,
          phone: row.phone,
          title: row.title,
          dept: row.dept,
          hospital: row.hospital,
          province: row.province ?? '',
          city: row.city ?? '',
          district: row.district ?? '',
          nationality: row.nationality || '中国',
          email: row.email ?? '',
          remark: row.remark ?? '',
          specialty: row.specialty,
        }
      : {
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
        }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value || !props.row) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const payload: ExpertUpdatePayload = {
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
  }
  await updateExpert(props.row.id, payload)
  ElMessage.success('专家信息已更新（演示）')
  emit('updated')
  visible.value = false
}
</script>

<template>
  <el-dialog v-model="visible" title="编辑专家" width="520px" :close-on-click-modal="false">
    <section v-if="expertText" class="edit-info">
      <span class="edit-info__label">编辑对象</span>
      <strong class="edit-info__value">{{ expertText }}</strong>
    </section>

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
          class="expert-edit-dialog__field"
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
          class="expert-edit-dialog__field"
          :options="EXPERT_REGION_OPTIONS"
          placeholder="请选择省 / 市 / 区（选填）"
          clearable
        />
      </el-form-item>
      <el-form-item label="国籍">
        <el-select
          v-model="form.nationality"
          class="expert-edit-dialog__field"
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
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" @click="handleSubmit"> 保存 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.expert-edit-dialog__field {
  width: 100%;
}

.edit-info {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
  padding: var(--spacing-sm) var(--spacing-md);
  margin-bottom: var(--spacing-md);
  background: var(--el-fill-color-light);
  border-radius: var(--border-radius-base);

  &__label {
    flex-shrink: 0;
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }

  &__value {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-primary);
  }
}
</style>
