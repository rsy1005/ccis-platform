<script setup lang="ts">
import type { IcuBedRow } from '@/shared/api/icu-api'
import { computed } from 'vue'
import { useDict } from '@/composables/useDict'
import { formatGender } from '@/utils/gender'

const props = defineProps<{
  row: IcuBedRow
}>()

defineEmits<{
  click: [row: IcuBedRow]
}>()

const { label: statusLabel, color: statusColor } = useDict('icu_bed_status')

function elTagType(color: string) {
  if (color === 'red') {
    return 'danger'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'green') {
    return 'success'
  }
  return 'info'
}

const borderClass = computed(() => `bed-card--${props.row.status.toLowerCase()}`)

const newsClass = computed(() => {
  const news = props.row.vitals.news
  if (news >= 7) {
    return 'bed-card__news bed-card__news--critical'
  }
  if (news >= 4) {
    return 'bed-card__news bed-card__news--attention'
  }
  return 'bed-card__news bed-card__news--stable'
})
</script>

<template>
  <button
    type="button"
    class="bed-card"
    :class="borderClass"
    :disabled="row.status === 'EMPTY'"
    @click="$emit('click', row)"
  >
    <header class="bed-card__header">
      <span class="bed-card__bedno">{{ row.bedNo }}</span>
      <el-tag
        v-if="row.status !== 'EMPTY'"
        :type="elTagType(statusColor(row.status) ?? '')"
        size="small"
        effect="dark"
      >
        {{ statusLabel(row.status) ?? row.status }}
      </el-tag>
      <span v-else class="bed-card__empty">空床</span>
    </header>

    <div class="bed-card__monitor">
      <span v-if="row.live" class="bed-card__live">LIVE</span>
      <div class="bed-card__monitor-icon">
        <!-- 模拟心电波形占位 -->
        <svg viewBox="0 0 120 60" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M2 30 L18 30 L26 10 L34 50 L42 30 L60 30 L68 18 L76 42 L84 30 L100 30 L108 22 L118 30"
            :stroke="
              row.status === 'CRITICAL'
                ? '#ef4444'
                : row.status === 'ATTENTION'
                  ? '#f59e0b'
                  : '#10b981'
            "
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
          />
        </svg>
      </div>
    </div>

    <footer v-if="row.status !== 'EMPTY'" class="bed-card__footer">
      <div class="bed-card__patient">
        <strong class="bed-card__name">{{ row.patientName }}</strong>
        <span class="bed-card__meta">
          {{ row.age }}岁 · {{ formatGender(row.gender) }} · {{ row.diagnosis }}
        </span>
      </div>

      <div class="bed-card__vitals">
        <div class="bed-card__vital">
          <span class="bed-card__vital-label">HR</span>
          <span class="bed-card__vital-value">{{ row.vitals.hr }}</span>
        </div>
        <div class="bed-card__vital">
          <span class="bed-card__vital-label">SpO₂</span>
          <span class="bed-card__vital-value">{{ row.vitals.spo2 }}%</span>
        </div>
        <div class="bed-card__vital">
          <span class="bed-card__vital-label">RR</span>
          <span class="bed-card__vital-value">{{ row.vitals.rr }}</span>
        </div>
        <div class="bed-card__vital">
          <span class="bed-card__vital-label">NIBP</span>
          <span class="bed-card__vital-value">{{ row.vitals.nibp }}</span>
        </div>
        <div :class="newsClass">
          <span class="bed-card__vital-label">NEWS</span>
          <span class="bed-card__vital-value">{{ row.vitals.news }}</span>
        </div>
      </div>

      <div v-if="row.remark" class="bed-card__remark">{{ row.remark }}</div>
    </footer>

    <footer v-else class="bed-card__footer bed-card__footer--empty">
      <span>暂无患者</span>
    </footer>
  </button>
</template>

<style scoped lang="scss">
.bed-card {
  --border-accent: var(--el-color-success);
  display: flex;
  flex-direction: column;
  width: 100%;
  min-height: 260px;
  padding: 0;
  border: 1px solid var(--el-border-color-lighter);
  border-left: 4px solid var(--border-accent);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  text-align: left;
  cursor: pointer;
  transition:
    transform 0.15s ease,
    box-shadow 0.15s ease,
    border-color 0.15s;
  overflow: hidden;

  &:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgb(0 0 0 / 6%);
  }

  &:disabled {
    cursor: default;
    opacity: 0.65;
  }

  &--critical {
    --border-accent: var(--el-color-danger);
  }

  &--attention {
    --border-accent: var(--el-color-warning);
  }

  &--stable {
    --border-accent: var(--el-color-success);
  }

  &--empty {
    --border-accent: var(--el-text-color-placeholder);
  }
}

.bed-card__header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 12px 0;
}

.bed-card__bedno {
  font-weight: 600;
  font-size: var(--font-size-base);
}

.bed-card__empty {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.bed-card__monitor {
  position: relative;
  flex: 1;
  min-height: 100px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 8px 12px 12px;
  border-radius: var(--border-radius-sm);
  background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
}

.bed-card__live {
  position: absolute;
  top: 6px;
  right: 8px;
  padding: 2px 6px;
  font-size: 10px;
  font-weight: 600;
  color: #fff;
  background: var(--el-color-danger);
  border-radius: 10px;
  animation: pulse 1.8s ease-in-out infinite;
}

@keyframes pulse {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.6;
  }
}

.bed-card__monitor-icon {
  width: 90%;

  svg {
    width: 100%;
    height: auto;
  }
}

.bed-card__footer {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 10px 12px 14px;
  border-top: 1px solid var(--el-border-color-lighter);

  &--empty {
    color: var(--el-text-color-placeholder);
    font-size: var(--font-size-sm);
    text-align: center;
  }
}

.bed-card__patient {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.bed-card__name {
  font-size: var(--font-size-base);
  color: var(--el-text-color-primary);
}

.bed-card__meta {
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.bed-card__vitals {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 4px;
}

.bed-card__vital {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 4px 2px;
  border-radius: 6px;
  background: var(--el-fill-color-lighter);
}

.bed-card__vital-label {
  font-size: 10px;
  color: var(--el-text-color-secondary);
  line-height: 1;
}

.bed-card__vital-value {
  margin-top: 2px;
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--el-text-color-primary);
  line-height: 1.2;
}

.bed-card__news {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 4px 2px;
  border-radius: 6px;
  background: var(--el-fill-color-lighter);

  &--critical {
    background: rgb(239 68 68 / 15%);

    .bed-card__vital-value {
      color: var(--el-color-danger);
    }
  }

  &--attention {
    background: rgb(245 158 11 / 15%);

    .bed-card__vital-value {
      color: var(--el-color-warning);
    }
  }

  &--stable {
    background: rgb(16 185 129 / 12%);

    .bed-card__vital-value {
      color: var(--el-color-success);
    }
  }
}

.bed-card__remark {
  margin-top: 2px;
  font-size: var(--font-size-xs);
  color: var(--el-color-primary);
}
</style>
