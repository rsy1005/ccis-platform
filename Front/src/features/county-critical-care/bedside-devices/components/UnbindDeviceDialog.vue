<script setup lang="ts">
import type { DeviceRow } from '@/shared/api/bedside-devices-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed } from 'vue'
import { unbindDevice } from '@/shared/api/bedside-devices-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  row: DeviceRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submitted: []
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const saving = computed(() => false) // 简化版本，Loading 直接用 promise

const infoBlock = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  return {
    code: row.code,
    type: row.type,
    boundDept: row.boundDept || '未绑定',
    bedNo: row.bedNo || '未绑定',
    patientName: row.patientName || '无',
    doctorName: row.doctorName || '无',
  }
})

async function handleConfirm() {
  if (!props.row) {
    visible.value = false
    return
  }
  try {
    await ElMessageBox.confirm(
      `确认将设备 ${props.row.code} 从「${props.row.boundDept || '—'} / ${props.row.bedNo || '—'}」解绑？解绑后设备恢复为空闲状态。`,
      '确认解绑',
      {
        confirmButtonText: '确认解绑',
        cancelButtonText: '取消',
        type: 'warning',
        confirmButtonClass: 'el-button--danger',
      },
    )
  } catch {
    return
  }
  try {
    await unbindDevice({ deviceId: props.row.id })
    ElMessage.success('设备已解绑，状态恢复为「空闲可领」')
    emit('submitted')
    visible.value = false
  } catch (error) {
    showActionError(error)
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="解绑设备" width="460px" :close-on-click-modal="false">
    <section v-if="infoBlock" class="dialog-info">
      <div class="dialog-info__head">
        <strong>{{ infoBlock.code }} · {{ infoBlock.type }}</strong>
      </div>
      <div class="dialog-info__rows">
        <div class="dialog-info__row">
          <span class="dialog-info__label">绑定科室</span>
          <span class="dialog-info__value">{{ infoBlock.boundDept }}</span>
        </div>
        <div class="dialog-info__row">
          <span class="dialog-info__label">关联床位</span>
          <span class="dialog-info__value">{{ infoBlock.bedNo }}</span>
        </div>
        <div class="dialog-info__row">
          <span class="dialog-info__label">关联患者</span>
          <span class="dialog-info__value">{{ infoBlock.patientName }}</span>
        </div>
        <div class="dialog-info__row">
          <span class="dialog-info__label">管床医生</span>
          <span class="dialog-info__value">{{ infoBlock.doctorName }}</span>
        </div>
      </div>
    </section>

    <div class="dialog-warn">
      <strong>⚠ 注意：</strong>
      解绑后设备将恢复为空闲状态，与当前科室、床位、患者的关联全部清除。
      如设备正在使用中，请先完成「结束使用」后再解绑。
    </div>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="danger" :loading="saving" @click="handleConfirm"> 确认解绑 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.dialog-info {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  padding: var(--spacing-md);
  margin-bottom: var(--spacing-md);
  background: var(--el-fill-color-light);
  border-radius: var(--border-radius-base);

  &__head {
    font-size: var(--font-size-sm);
    color: var(--el-color-primary);
    font-weight: 600;
  }

  &__rows {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px var(--spacing-md);
  }

  &__row {
    display: flex;
    gap: var(--spacing-xs);
    font-size: var(--font-size-xs);
  }

  &__label {
    color: var(--el-text-color-secondary);
    flex-shrink: 0;
  }

  &__value {
    color: var(--el-text-color-primary);
    font-weight: 500;
  }
}

.dialog-warn {
  padding: var(--spacing-sm) var(--spacing-md);
  border-radius: var(--border-radius-sm);
  background: var(--el-color-danger-light-9);
  color: var(--el-color-danger);
  font-size: var(--font-size-xs);
  line-height: 1.6;
}
</style>
