<script setup lang="ts">
import type { WorkbenchHighlight } from '@/features/handover-center/types/handover-patient'
import { useDict } from '@/composables/useDict'

const props = defineProps<{
  highlights: WorkbenchHighlight[]
  loading: boolean
  broughtCount?: number
}>()

const emit = defineEmits<{
  openSheet: [sheetId: string]
  openBoard: [patientId: string]
}>()

const { label: unitLabel } = useDict('handover_unit')
const { label: tagLabel, color: tagColor } = useDict('handover_clinical_tag')

const REASON_TONE: Record<string, 'danger' | 'warning' | 'primary'> = {
  危重: 'danger',
  特殊患者: 'warning',
  待转运: 'primary',
  超时滞留: 'danger',
  待会诊: 'primary',
}

function reasonTone(reason: string) {
  return REASON_TONE[reason] ?? 'primary'
}

function tagType(tag: string) {
  const color = tagColor(tag) ?? ''
  if (color === 'red') {
    return 'danger'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'purple') {
    return 'info'
  }
  if (color === 'cyan') {
    return 'success'
  }
  return 'primary'
}

function handleOpen(item: WorkbenchHighlight) {
  if (item.sheetId) {
    emit('openSheet', item.sheetId)
    return
  }
  emit('openBoard', item.patientId)
}
</script>

<template>
  <section class="critical-card">
    <header class="critical-card__head">
      <div>
        <span class="critical-card__title">危重 / 特殊患者置顶</span>
        <span class="critical-card__hint">
          <template v-if="props.broughtCount"> 台账带入 {{ props.broughtCount }} 人 · </template>
          本班需重点交班 {{ props.highlights.length }} 人
        </span>
      </div>
    </header>

    <div v-loading="props.loading" class="critical-card__body">
      <div
        v-for="item in props.highlights"
        :key="item.patientId"
        class="critical-item"
        :class="`critical-item--${reasonTone(item.reason)}`"
      >
        <div class="critical-item__main">
          <div class="critical-item__title">
            <el-tag size="small" :type="reasonTone(item.reason)" effect="dark">
              {{ item.reason }}
            </el-tag>
            <span class="critical-item__name">{{ item.bedNo }} · {{ item.name }}</span>
            <span class="critical-item__unit">{{ unitLabel(item.unit) }}</span>
          </div>
          <div class="critical-item__tags">
            <el-tag
              v-for="tag in item.careTags"
              :key="tag"
              size="small"
              :type="tagType(tag)"
              effect="plain"
            >
              {{ tagLabel(tag) }}
            </el-tag>
            <el-tag v-if="!item.narrativeReady" size="small" type="info" effect="plain">
              叙述待补
            </el-tag>
          </div>
        </div>
        <div class="critical-item__actions">
          <el-button size="small" link type="primary" @click="handleOpen(item)">
            {{ item.sheetId ? '进入交班单' : '去补叙述' }}
          </el-button>
        </div>
      </div>
      <el-empty
        v-if="!props.loading && !props.highlights.length"
        description="本班暂无危重或特殊患者"
        :image-size="72"
      />
    </div>
  </section>
</template>

<style scoped lang="scss">
.critical-card {
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.critical-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px var(--spacing-lg);
  border-bottom: 1px solid var(--color-border-light);
}

.critical-card__title {
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.critical-card__hint {
  margin-left: var(--spacing-sm);
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.critical-card__body {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: var(--spacing-sm);
  padding: var(--spacing-md);
  min-height: 80px;
}

.critical-item {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  padding: 10px var(--spacing-md);
  background: var(--color-bg-muted);
  border-left: 3px solid var(--color-primary);
  border-radius: var(--border-radius-base);
}

.critical-item--danger {
  border-left-color: var(--color-danger);
  background: var(--color-danger-soft, rgb(245 63 63 / 8%));
}

.critical-item--warning {
  border-left-color: var(--color-warning);
}

.critical-item__main {
  flex: 1;
  min-width: 0;
}

.critical-item__title {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.critical-item__name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.critical-item__unit {
  font-size: var(--font-size-xs);
  font-weight: 400;
  color: var(--color-text-secondary);
}

.critical-item__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 6px;
}

.critical-item__actions {
  flex: none;
}
</style>
