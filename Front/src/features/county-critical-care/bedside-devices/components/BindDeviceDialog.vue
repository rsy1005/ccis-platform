<script setup lang="ts">
import type { FormInstance, FormRules } from 'element-plus'
import type { DeviceRow } from '@/shared/api/bedside-devices-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect } from '@/constants/validation'
import { bindDevice } from '@/shared/api/bedside-devices-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  row: DeviceRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submitted: []
}>()

const DEPT_OPTIONS = ['急诊科', 'ICU', '呼吸科', '心内科', '神经内科', '产科', '新生儿科']
const BED_OPTIONS_CACHE: Record<string, string[]> = {}

function bedsOf(dept: string): string[] {
  if (!dept) {
    return []
  }
  if (BED_OPTIONS_CACHE[dept]) {
    return BED_OPTIONS_CACHE[dept]
  }
  const beds: string[] = []
  for (let i = 1; i <= 12; i++) {
    beds.push(`${dept}-${String(i).padStart(2, '0')}`)
  }
  BED_OPTIONS_CACHE[dept] = beds
  return beds
}

interface BindForm {
  boundDept: string
  bedNo: string
}

const EMPTY_FORM: BindForm = {
  boundDept: '',
  bedNo: '',
}

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const formRef = ref<FormInstance>()
const form = ref<BindForm>({ ...EMPTY_FORM })
const saving = ref(false)

const rules: FormRules<BindForm> = {
  boundDept: [requiredSelect('请选择绑定科室')],
  bedNo: [requiredSelect('请选择关联床位')],
}

const infoBlock = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  return {
    code: row.code,
    type: row.type,
    location: row.location,
    orgDept: row.orgDept || '未指定',
  }
})

watch(
  () => form.value.boundDept,
  () => {
    // 切换科室时清空床位
    form.value.bedNo = ''
  },
)

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    form.value = {
      boundDept: props.row?.boundDept ?? '',
      bedNo: props.row?.bedNo ?? '',
    }
    void nextTick(() => formRef.value?.clearValidate())
  },
)

async function handleSubmit() {
  if (!formRef.value || saving.value || !props.row) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  saving.value = true
  try {
    await bindDevice({
      deviceId: props.row.id,
      boundDept: form.value.boundDept,
      bedNo: form.value.bedNo,
    })
    ElMessage.success(
      `已绑定到 ${form.value.boundDept} · ${form.value.bedNo}，设备状态变更为「已绑定」`,
    )
    emit('submitted')
    visible.value = false
  } catch (error) {
    showActionError(error)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog
    v-model="visible"
    title="绑定设备到科室床位"
    width="480px"
    :close-on-click-modal="false"
  >
    <section v-if="infoBlock" class="dialog-info">
      <div class="dialog-info__head">
        <strong>{{ infoBlock.code }} · {{ infoBlock.type }}</strong>
      </div>
      <div class="dialog-info__meta">
        位置：{{ infoBlock.location }} · 所属科室：{{ infoBlock.orgDept }}
      </div>
    </section>

    <el-form ref="formRef" :model="form" :rules="rules" label-width="96px" class="dialog-form">
      <el-form-item label="绑定科室" prop="boundDept">
        <el-select
          v-model="form.boundDept"
          class="dialog-form__field"
          placeholder="选择科室"
          filterable
        >
          <el-option v-for="dept in DEPT_OPTIONS" :key="dept" :label="dept" :value="dept" />
        </el-select>
      </el-form-item>

      <el-form-item label="关联床位" prop="bedNo">
        <el-select
          v-model="form.bedNo"
          class="dialog-form__field"
          placeholder="先选择科室"
          filterable
          :disabled="!form.boundDept"
        >
          <el-option v-for="bed in bedsOf(form.boundDept)" :key="bed" :label="bed" :value="bed" />
        </el-select>
        <div class="dialog-form__hint">绑定后该床位关联的患者将自动联动到此设备</div>
      </el-form-item>

      <div class="dialog-tip">
        绑定完成后设备状态变更为「已绑定」，可由科室医生发起「开始使用」。
      </div>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="saving" @click="handleSubmit"> 确认绑定 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.dialog-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: var(--spacing-sm) var(--spacing-md);
  margin-bottom: var(--spacing-md);
  background: var(--el-fill-color-light);
  border-radius: var(--border-radius-base);

  &__head {
    font-size: var(--font-size-sm);
    color: var(--el-color-primary);
  }

  &__meta {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.dialog-form {
  :deep(.el-form-item) {
    margin-bottom: var(--spacing-md);
  }

  &__field {
    width: 100%;
  }

  &__hint {
    margin-top: var(--spacing-xs);
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.dialog-tip {
  padding: var(--spacing-sm) var(--spacing-md);
  border-radius: var(--border-radius-sm);
  background: var(--el-color-primary-light-9);
  color: var(--el-color-primary);
  font-size: var(--font-size-xs);
  line-height: 1.6;
}
</style>
