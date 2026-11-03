<script setup lang="ts">
import type { SpecialPatientCard } from '@/features/handover-center/types/special-patient'
import { computed } from 'vue'

defineProps<{
  missing: number
}>()

const card = defineModel<SpecialPatientCard>('card', { required: true })

const RESPIRATORY_OPTIONS = ['有创机械通气', '无创通气', '高流量氧疗', '鼻导管']

const respiratory = computed({
  get: () => card.value.treatment.respiratorySupport ?? [],
  set: (value: string[]) => {
    card.value.treatment.respiratorySupport = value
  },
})

function textModel(key: 'ecmo' | 'vasoactive' | 'antibiotics' | 'otherDrugs') {
  return computed({
    get: () => card.value.treatment[key] ?? '',
    set: (value: string) => {
      card.value.treatment[key] = value
    },
  })
}

const ecmo = textModel('ecmo')
const vasoactive = textModel('vasoactive')
const antibiotics = textModel('antibiotics')
const otherDrugs = textModel('otherDrugs')

const crrtMode = computed({
  get: () => card.value.treatment.crrt?.mode ?? '',
  set: (value: string) => {
    card.value.treatment.crrt = { ...card.value.treatment.crrt, mode: value }
  },
})

const crrtUltrafiltration = computed<number | undefined>({
  get: () => card.value.treatment.crrt?.ultrafiltration,
  set: (value: number | undefined) => {
    card.value.treatment.crrt = { ...card.value.treatment.crrt, ultrafiltration: value }
  },
})
</script>

<template>
  <section class="special-card">
    <header class="special-card__head">
      <h2 class="special-card__title">关键治疗</h2>
      <el-tag size="small" :type="missing ? 'danger' : 'success'" effect="plain">
        {{ missing ? `缺失 ${missing} 项` : '完整' }}
      </el-tag>
    </header>

    <div class="special-card__body">
      <label class="special-field">
        <span class="special-field__label">ECMO</span>
        <el-input v-model="ecmo" size="small" placeholder="如 VV-ECMO / 无" />
      </label>

      <div class="special-field">
        <span class="special-field__label">呼吸支持</span>
        <el-select
          v-model="respiratory"
          multiple
          size="small"
          placeholder="请选择呼吸支持方式"
          class="special-select"
        >
          <el-option v-for="item in RESPIRATORY_OPTIONS" :key="item" :label="item" :value="item" />
        </el-select>
      </div>

      <label class="special-field">
        <span class="special-field__label">血管活性药</span>
        <el-input v-model="vasoactive" size="small" placeholder="药名与剂量" />
      </label>

      <label class="special-field">
        <span class="special-field__label">抗生素</span>
        <el-input v-model="antibiotics" size="small" placeholder="药名与方案" />
      </label>

      <label class="special-field">
        <span class="special-field__label">CRRT 模式</span>
        <el-input v-model="crrtMode" size="small" placeholder="如 CVVH" />
      </label>

      <label class="special-field">
        <span class="special-field__label">超滤量（ml/h）</span>
        <el-input-number
          v-model="crrtUltrafiltration"
          size="small"
          :min="0"
          :controls="false"
          class="special-select"
        />
      </label>

      <label class="special-field special-field--full">
        <span class="special-field__label">其他特殊用药</span>
        <el-input v-model="otherDrugs" size="small" placeholder="如丙种球蛋白、生长抑素" />
      </label>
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
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: var(--spacing-md);
}

.special-field {
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
}

.special-field--full {
  grid-column: 1 / -1;
}

.special-field__label {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.special-select {
  width: 100%;
}

@media (width <= 900px) {
  .special-card__body {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
