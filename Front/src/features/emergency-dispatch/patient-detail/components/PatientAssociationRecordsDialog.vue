<script setup lang="ts">
import type { PatientAssociationRecord } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import type { PatientRow } from '@/features/emergency-dispatch/patient-list/types/patient'
import { computed } from 'vue'
import { formatDate } from '@/utils/format-date'
import { formatGender } from '@/utils/gender'

const props = defineProps<{
  modelValue: boolean
  records: PatientAssociationRecord[]
  /** 当前临时患者，用于展示记录归属 */
  temporaryPatient?: PatientRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
</script>

<template>
  <el-dialog
    v-model="visible"
    class="association-records-dialog"
    title="关联记录"
    width="900px"
    :close-on-click-modal="false"
  >
    <div v-if="temporaryPatient" class="association-records__target">
      <span class="association-records__target-label">临时身份</span>
      <span class="association-records__target-name">
        {{ temporaryPatient.name || '临时患者' }}
      </span>
      <span class="association-records__target-no">{{ temporaryPatient.patientNo }}</span>
    </div>

    <p class="association-records__hint">
      按操作时间倒序展示；更正记录完整保留关联前后的正式身份、操作人与时间。
    </p>

    <div class="association-records__table">
      <el-table :data="records" row-key="id" max-height="420" border>
        <el-table-column label="操作时间" width="160">
          <template #default="{ row }">
            {{ formatDate(row.operatedAt, 'YYYY-MM-DD HH:mm:ss') }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="100">
          <template #default="{ row }">
            <el-tag
              size="small"
              :type="row.action === 'correct' ? 'warning' : 'success'"
              :effect="row.action === 'correct' ? 'light' : 'plain'"
            >
              {{ row.action === 'correct' ? '更正关联' : '首次关联' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="关联前" min-width="190">
          <template #default="{ row }">
            <div v-if="row.before" class="association-records__identity">
              <span class="association-records__name">{{ row.before.name }}</span>
              <span class="association-records__meta">{{ row.before.patientNo }}</span>
              <span class="association-records__meta">
                {{ formatGender(row.before.gender) }} · {{ row.before.age }} 岁
              </span>
            </div>
            <div v-else class="association-records__identity">
              <span class="association-records__name">{{ row.temporaryPatient.name }}</span>
              <span class="association-records__meta">
                临时编号 {{ row.temporaryPatient.patientNo }}
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="关联后" min-width="220">
          <template #default="{ row }">
            <div class="association-records__identity">
              <span class="association-records__name">{{ row.after.name }}</span>
              <span class="association-records__meta">{{ row.after.patientNo }}</span>
              <span class="association-records__meta">
                就诊号 {{ row.after.relatedEventNo || '—' }}
              </span>
              <span class="association-records__meta">
                {{ formatGender(row.after.gender) }} · {{ row.after.age }} 岁
              </span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="operatorName" label="操作人" width="110" />
        <el-table-column label="更正原因" min-width="150">
          <template #default="{ row }">
            {{ row.reason || '—' }}
          </template>
        </el-table-column>
        <template #empty>
          <el-empty description="暂无关联记录" :image-size="72" />
        </template>
      </el-table>
    </div>

    <template #footer>
      <el-button type="primary" @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.association-records__target {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-sm);
}

.association-records__target-label {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.association-records__target-name {
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.association-records__target-no {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.association-records__hint {
  margin: 0 0 var(--spacing-md);
  font-size: var(--font-size-xs);
  line-height: 1.6;
  color: var(--color-text-secondary);
}

.association-records__table :deep(.el-table) {
  font-size: var(--font-size-sm);
}

.association-records__identity {
  display: flex;
  flex-direction: column;
  gap: 2px;
  line-height: 1.5;
}

.association-records__name {
  font-weight: 500;
  color: var(--color-text);
}

.association-records__meta {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}
</style>
