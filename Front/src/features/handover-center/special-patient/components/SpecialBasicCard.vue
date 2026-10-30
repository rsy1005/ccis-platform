<script setup lang="ts">
import type { SpecialPatientCard } from '@/features/handover-center/types/special-patient'
import { computed } from 'vue'

defineProps<{
  missing: number
}>()

const card = defineModel<SpecialPatientCard>('card', { required: true })

const bpText = computed({
  get: () => card.value.vitals.bp ?? '',
  set: (value: string) => {
    card.value.vitals.bp = value
  },
})

const diagnosisText = computed({
  get: () => card.value.diagnoses.join('，'),
  set: (value: string) => {
    card.value.diagnoses = value
      .split(/[，,]/)
      .map((item) => item.trim())
      .filter(Boolean)
      .slice(0, 5)
  },
})

function removeDiagnosis(index: number) {
  card.value.diagnoses.splice(index, 1)
}
</script>

<template>
  <section class="special-card">
    <header class="special-card__head">
      <h2 class="special-card__title">基本信息</h2>
      <el-tag size="small" :type="missing ? 'danger' : 'success'" effect="plain">
        {{ missing ? `缺失 ${missing} 项` : '完整' }}
      </el-tag>
    </header>

    <div class="special-card__body">
      <label class="special-field special-field--full">
        <span class="special-field__label">主诉</span>
        <el-input
          v-model="card.chiefComplaint"
          size="small"
          maxlength="100"
          placeholder="请输入主诉"
        />
      </label>

      <div class="special-field special-field--full">
        <span class="special-field__label">诊断（最多 5 个，逗号分隔）</span>
        <el-input v-model="diagnosisText" size="small" placeholder="如：重症肺炎，呼吸衰竭" />
        <div v-if="card.diagnoses.length" class="special-tags">
          <el-tag
            v-for="(diagnosis, index) in card.diagnoses"
            :key="`${diagnosis}-${index}`"
            size="small"
            closable
            @close="removeDiagnosis(index)"
          >
            {{ diagnosis }}
          </el-tag>
        </div>
      </div>

      <div class="special-vitals">
        <label class="special-field">
          <span class="special-field__label">T（℃）</span>
          <el-input-number
            v-model="card.vitals.t"
            size="small"
            :precision="1"
            :step="0.1"
            :controls="false"
            class="special-input"
          />
        </label>
        <label class="special-field">
          <span class="special-field__label">HR（次/分）</span>
          <el-input-number
            v-model="card.vitals.hr"
            size="small"
            :controls="false"
            class="special-input"
          />
        </label>
        <label class="special-field">
          <span class="special-field__label">BP（mmHg）</span>
          <el-input v-model="bpText" size="small" placeholder="如 120/80" />
        </label>
        <label class="special-field">
          <span class="special-field__label">RR（次/分）</span>
          <el-input-number
            v-model="card.vitals.rr"
            size="small"
            :controls="false"
            class="special-input"
          />
        </label>
        <label class="special-field">
          <span class="special-field__label">SpO₂（%）</span>
          <el-input-number
            v-model="card.vitals.spo2"
            size="small"
            :min="0"
            :max="100"
            :controls="false"
            class="special-input"
          />
        </label>
      </div>
    </div>
  </section>
</template>

<style scoped lang="scss">
.special-card {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.special-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding-left: 10px;
  margin-bottom: var(--spacing-md);
  border-left: 3px solid var(--color-primary);
}

.special-card__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.special-card__body {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.special-field {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
}

.special-field--full {
  width: 100%;
}

.special-field__label {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.special-vitals {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: var(--spacing-md);
}

.special-input {
  width: 100%;
}

.special-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 6px;
}
</style>
