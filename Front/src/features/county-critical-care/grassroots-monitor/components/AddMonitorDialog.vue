<!-- 通用组件 增加监护弹窗 · 选择机构 + 输入监护接口地址 · 确认后演示提示并关闭；正式接入由父级监听 confirm 处理 -->
<script setup lang="ts">
import type { FormInstance, FormItemRule, FormRules } from 'element-plus'
import type { DepartmentOrgOption } from '@/features/system-config/department-management/types/department'
import { ElMessage } from 'element-plus'
import { computed, onMounted, reactive, ref } from 'vue'
import { requiredSelect } from '@/constants/validation'
import { fetchDepartmentOrgs } from '@/shared/api/department-management-api'

const props = defineProps<{
  modelValue: boolean
  /** 预选机构名（从机构卡片进入时自动选中对应机构） */
  presetOrgName?: string
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
  (e: 'confirm', payload: { orgId: string; orgName: string; endpoint: string }): void
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const orgOptions = ref<DepartmentOrgOption[]>([])
const orgLoading = ref(false)
const form = reactive<{ orgId: string; endpoint: string }>({ orgId: '', endpoint: '' })

/** 接口地址校验：必填且需带协议前缀（http/https/rtmp 等流协议均可）。 */
const endpointRule: FormItemRule = {
  trigger: 'blur',
  validator: (_rule, value: string, callback) => {
    const text = (value ?? '').trim()
    if (!text) {
      callback(new Error('请输入监护接口地址'))
      return
    }
    if (!/^[a-z][a-z\d+\-.]*:\/\//i.test(text)) {
      callback(new Error('接口地址需以 http:// 或 https:// 等协议前缀开头'))
      return
    }
    callback()
  },
}

const rules: FormRules = {
  orgId: [requiredSelect('请选择机构')],
  endpoint: [endpointRule],
}

onMounted(() => {
  void loadOrgs()
})

/** 机构选项来自科室管理共用的机构列表，接口就绪后按接入范围过滤。 */
async function loadOrgs() {
  if (orgOptions.value.length > 0) {
    return
  }
  orgLoading.value = true
  try {
    orgOptions.value = await fetchDepartmentOrgs()
  } finally {
    orgLoading.value = false
  }
}

function resetForm() {
  form.orgId = ''
  form.endpoint = ''
}

/** 每次打开弹窗重置表单，并按预选机构名回填。 */
async function handleOpen() {
  resetForm()
  if (!props.presetOrgName) {
    return
  }
  await loadOrgs()
  const matched = orgOptions.value.find((item) => item.name === props.presetOrgName)
  if (matched) {
    form.orgId = matched.id
  }
}

async function handleConfirm() {
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  const org = orgOptions.value.find((item) => item.id === form.orgId)
  emit('confirm', { orgId: form.orgId, orgName: org?.name ?? '', endpoint: form.endpoint.trim() })
  ElMessage.success(`已向「${org?.name ?? '所选机构'}」发起监护接入（演示）`)
  visible.value = false
}
</script>

<template>
  <el-dialog
    v-model="visible"
    title="增加监护"
    width="460px"
    destroy-on-close
    @open="handleOpen"
  >
    <el-form ref="formRef" :model="form" :rules="rules" label-width="90px">
      <el-form-item label="机构" prop="orgId">
        <el-select
          v-model="form.orgId"
          v-loading="orgLoading"
          placeholder="请选择机构"
          filterable
          style="width: 100%"
        >
          <el-option v-for="org in orgOptions" :key="org.id" :label="org.name" :value="org.id" />
        </el-select>
      </el-form-item>
      <el-form-item label="接口地址" prop="endpoint">
        <el-input
          v-model="form.endpoint"
          placeholder="设备 / 视频流接口地址，如 https://…"
          clearable
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" @click="handleConfirm">确认接入</el-button>
    </template>
  </el-dialog>
</template>
