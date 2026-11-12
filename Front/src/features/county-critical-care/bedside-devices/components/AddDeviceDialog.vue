<!-- 通用组件 增加设备弹窗 · 选择设备编号 + 输入数据采集接口路径 · 确认后演示提示并关闭；正式接入由父级监听 confirm 处理 -->
<script setup lang="ts">
import type { FormInstance, FormItemRule, FormRules } from 'element-plus'
import type { DeviceRow } from '@/shared/api/bedside-devices-api'
import { ElMessage } from 'element-plus'
import { computed, onMounted, reactive, ref } from 'vue'
import { requiredSelect } from '@/constants/validation'
import { fetchDevices } from '@/shared/api/bedside-devices-api'

const props = defineProps<{ modelValue: boolean }>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
  (e: 'confirm', payload: { code: string; endpoint: string }): void
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const deviceRows = ref<DeviceRow[]>([])
const deviceLoading = ref(false)
const form = reactive<{ code: string; endpoint: string }>({ code: '', endpoint: '' })

/** 接口路径校验：必填且需带协议前缀（http/https/rtsp 等均可）。 */
const endpointRule: FormItemRule = {
  trigger: 'blur',
  validator: (_rule, value: string, callback) => {
    const text = (value ?? '').trim()
    if (!text) {
      callback(new Error('请输入接口路径'))
      return
    }
    if (!/^[a-z][a-z\d+\-.]*:\/\//i.test(text)) {
      callback(new Error('接口路径需以 http:// 或 https:// 等协议前缀开头'))
      return
    }
    callback()
  },
}

const rules: FormRules = {
  code: [requiredSelect('请选择设备编号')],
  endpoint: [endpointRule],
}

onMounted(() => {
  void loadDeviceOptions()
})

/** 设备编号选项取自设备台账（外部系统镜像）；接口就绪后改为待接入设备列表接口。 */
async function loadDeviceOptions() {
  if (deviceRows.value.length > 0) {
    return
  }
  deviceLoading.value = true
  try {
    const page = await fetchDevices({
      pageNum: 1,
      pageSize: 200,
      status: '',
      typeCode: '',
      patientKeyword: '',
      dept: '',
      code: '',
    })
    deviceRows.value = page.list
  } finally {
    deviceLoading.value = false
  }
}

/** 每次打开弹窗重置表单，避免残留上次输入。 */
function resetForm() {
  form.code = ''
  form.endpoint = ''
}

async function handleConfirm() {
  if (!formRef.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  emit('confirm', { code: form.code, endpoint: form.endpoint.trim() })
  ElMessage.success(`设备「${form.code}」已登记采集接口（演示）`)
  visible.value = false
}
</script>

<template>
  <el-dialog
    v-model="visible"
    title="增加设备"
    width="460px"
    destroy-on-close
    @open="resetForm"
  >
    <el-form ref="formRef" :model="form" :rules="rules" label-width="90px">
      <el-form-item label="设备编号" prop="code">
        <el-select
          v-model="form.code"
          v-loading="deviceLoading"
          placeholder="请选择设备编号"
          filterable
          style="width: 100%"
        >
          <el-option v-for="row in deviceRows" :key="row.id" :label="row.code" :value="row.code">
            <span>{{ row.code }}</span>
            <span class="add-device__type">{{ row.orgDept }}</span>
          </el-option>
        </el-select>
      </el-form-item>
      <el-form-item label="接口路径" prop="endpoint">
        <el-input
          v-model="form.endpoint"
          placeholder="数据采集接口路径，如 https://…"
          clearable
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" @click="handleConfirm">确认增加</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.add-device__type {
  float: right;
  margin-left: 12px;
  font-size: 11px;
  color: var(--el-text-color-placeholder);
}
</style>
