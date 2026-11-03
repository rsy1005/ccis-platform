<script setup lang="ts">
import type { HandoverUnit } from '@/features/handover-center/types/handover-unit'
import type { LedgerPatient } from '@/shared/api/handover-api'
import { useDict } from '@/composables/useDict'

const props = defineProps<{
  patient: LedgerPatient | null
  options: HandoverUnit[]
  loading: boolean
}>()
const emit = defineEmits<{
  confirm: []
}>()
const visible = defineModel<boolean>({ required: true })
const target = defineModel<HandoverUnit | ''>('target', { required: true })

const { label: unitLabel } = useDict('handover_unit')
</script>

<template>
  <el-dialog v-model="visible" title="转入其他单元" width="420px">
    <p class="transfer__tip">
      {{ props.patient?.name }}（{{ props.patient?.bedNo }}）将转出当前单元，并同步生成转入记录。
    </p>
    <el-radio-group v-model="target" class="transfer__options">
      <el-radio v-for="item in props.options" :key="item" :value="item">
        {{ unitLabel(item) }}
      </el-radio>
    </el-radio-group>
    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="props.loading" @click="emit('confirm')">
        确认转入
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.transfer__tip {
  margin: 0 0 var(--spacing-md);
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.transfer__options {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}
</style>
