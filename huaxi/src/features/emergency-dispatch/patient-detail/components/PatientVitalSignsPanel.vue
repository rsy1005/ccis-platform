<script setup lang="ts">
import type { PatientVitalSigns } from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed } from 'vue'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { formatDate } from '@/utils/format-date'

interface VitalItem {
  label: string
  value: string
  unit: string
}

const props = defineProps<{
  vitalSigns: PatientVitalSigns | null
  loading: boolean
}>()

const vitalItems = computed<VitalItem[]>(() => {
  const data = props.vitalSigns
  if (!data) {
    return []
  }
  const bloodPressure =
    data.systolicPressure !== undefined && data.diastolicPressure !== undefined
      ? `${data.systolicPressure}/${data.diastolicPressure}`
      : '—'
  return [
    {
      label: '体温',
      value: data.temperature !== undefined ? data.temperature.toFixed(1) : '—',
      unit: '℃',
    },
    {
      label: '心率',
      value: data.heartRate !== undefined ? String(data.heartRate) : '—',
      unit: '次/分',
    },
    {
      label: '呼吸',
      value: data.respiratoryRate !== undefined ? String(data.respiratoryRate) : '—',
      unit: '次/分',
    },
    { label: '血压', value: bloodPressure, unit: 'mmHg' },
    {
      label: '血氧饱和度',
      value: data.oxygenSaturation !== undefined ? String(data.oxygenSaturation) : '—',
      unit: '%',
    },
  ]
})

const measuredAtText = computed(() =>
  props.vitalSigns?.measuredAt ? formatDate(props.vitalSigns.measuredAt, 'YYYY-MM-DD HH:mm') : '—',
)

const sourceText = computed(() => props.vitalSigns?.source || '—')
</script>

<template>
  <div v-loading="loading" class="vital-panel">
    <template v-if="vitalSigns">
      <div class="vital-grid">
        <div v-for="item in vitalItems" :key="item.label" class="vital-item">
          <span class="vital-item__label">{{ item.label }}</span>
          <span class="vital-item__value">
            {{ item.value }}
            <small class="vital-item__unit">{{ item.unit }}</small>
          </span>
        </div>
      </div>
      <p class="vital-meta">采集时间：{{ measuredAtText }} · 来源：{{ sourceText }}</p>
    </template>
    <DetailEmpty v-else-if="!loading" description="暂未采集生命体征" />
  </div>
</template>

<style scoped lang="scss">
.vital-panel {
  min-height: 120px;
}

.vital-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: var(--spacing-md);
}

.vital-item {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: var(--spacing-lg);
  background: var(--color-bg-muted);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.vital-item__label {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.vital-item__value {
  font-size: 22px;
  font-weight: 600;
  line-height: 1.2;
  color: var(--color-text);
}

.vital-item__unit {
  margin-left: 2px;
  font-size: var(--font-size-xs);
  font-weight: 400;
  color: var(--color-text-secondary);
}

.vital-meta {
  margin: var(--spacing-md) 0 0;
  font-size: var(--font-size-sm);
  line-height: 1.5;
  color: var(--color-text-secondary);
}

@media (width <= 900px) {
  .vital-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
