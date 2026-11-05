<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type {
  EventDetailRiskLevel,
  EventInfoUpdatePayload,
  EventListItem,
} from '@/features/emergency-dispatch/event-list/types/event'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { fetchEventDetail, updateEvent } from '@/shared/api/event-api'
import { showActionError } from '@/utils/request'

interface EventEditForm {
  riskLevel: EventDetailRiskLevel | ''
  targetOrgId: string
  chiefComplaint: string
  sceneNote: string
}

const props = defineProps<{
  modelValue: boolean
  row: EventListItem | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  updated: []
}>()

const RISK_OPTIONS: Array<{ value: EventDetailRiskLevel; label: string }> = [
  { value: 'HIGH', label: '高风险' },
  { value: 'MEDIUM', label: '中风险' },
  { value: 'LOW', label: '低风险' },
]

const formRef = ref<FormInstance>()
const loading = ref(false)
const submitting = ref(false)
const version = ref<number | null>(null)
const form = ref<EventEditForm>(emptyForm())

const rules: FormRules<EventEditForm> = {
  targetOrgId: [
    {
      validator: (_rule, value: string, callback) => {
        const text = value.trim()
        if (text === '' || /^\d+$/.test(text)) {
          callback()
          return
        }
        callback(new Error('目标机构 ID 须为数字'))
      },
      trigger: 'blur',
    },
  ],
  chiefComplaint: [{ max: 500, message: '主诉最多 500 个字符', trigger: 'blur' }],
  sceneNote: [{ max: 1000, message: '现场备注最多 1000 个字符', trigger: 'blur' }],
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened || !props.row) {
      return
    }
    void loadDetail(props.row)
  },
)

function emptyForm(): EventEditForm {
  return {
    riskLevel: '',
    targetOrgId: '',
    chiefComplaint: '',
    sceneNote: '',
  }
}

/** 列表没有乐观锁版本号，打开时向详情取 version，并回填可改字段。 */
async function loadDetail(row: EventListItem) {
  loading.value = true
  version.value = null
  form.value = {
    riskLevel: row.riskLevel,
    targetOrgId: row.targetOrgId ?? '',
    chiefComplaint: row.chiefComplaint,
    sceneNote: '',
  }
  try {
    const detail = await fetchEventDetail(row.id)
    version.value = detail.version
    form.value = {
      riskLevel: detail.riskLevel,
      targetOrgId: detail.targetOrgId ?? '',
      chiefComplaint: detail.chiefComplaint ?? '',
      sceneNote: '',
    }
  } catch (error) {
    showActionError(error)
    visible.value = false
  } finally {
    loading.value = false
    void nextTick(() => formRef.value?.clearValidate())
  }
}

function buildPayload(currentVersion: number): EventInfoUpdatePayload {
  const payload: EventInfoUpdatePayload = {
    version: currentVersion,
    targetOrgId: form.value.targetOrgId.trim() || null,
    chiefComplaint: form.value.chiefComplaint.trim(),
  }
  if (form.value.riskLevel) {
    payload.riskLevel = form.value.riskLevel
  }
  const sceneNote = form.value.sceneNote.trim()
  if (sceneNote) {
    payload.sceneNote = sceneNote
  }
  return payload
}

async function handleSubmit() {
  if (!formRef.value || !props.row || version.value === null || submitting.value) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  submitting.value = true
  try {
    await updateEvent(props.row.id, buildPayload(version.value))
    ElMessage.success('事件信息已修改')
    emit('updated')
    visible.value = false
  } catch (error) {
    showActionError(error)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="修改事件信息" width="520px" :close-on-click-modal="false">
    <el-form ref="formRef" v-loading="loading" :model="form" :rules="rules" label-width="88px">
      <el-form-item label="风险等级" prop="riskLevel">
        <el-select v-model="form.riskLevel" class="event-edit-dialog__field" clearable>
          <el-option
            v-for="item in RISK_OPTIONS"
            :key="item.value"
            :label="item.label"
            :value="item.value"
          />
        </el-select>
      </el-form-item>
      <el-form-item label="目标机构" prop="targetOrgId">
        <el-input v-model="form.targetOrgId" placeholder="请输入目标机构 ID" clearable />
      </el-form-item>
      <el-form-item label="主诉" prop="chiefComplaint">
        <el-input
          v-model="form.chiefComplaint"
          maxlength="500"
          placeholder="请输入主诉"
          clearable
        />
      </el-form-item>
      <el-form-item label="现场备注" prop="sceneNote">
        <el-input
          v-model="form.sceneNote"
          type="textarea"
          :rows="3"
          maxlength="1000"
          show-word-limit
          placeholder="请输入现场备注"
        />
      </el-form-item>
    </el-form>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="submitting" :disabled="loading" @click="handleSubmit">
        保存
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.event-edit-dialog__field {
  width: 100%;
}
</style>
