<script setup lang="ts">
import type { BedTile } from '@/shared/api/bed-overview-api'
import { computed } from 'vue'
import { useDict } from '@/composables/useDict'

const props = defineProps<{
  row: BedTile
}>()

const emit = defineEmits<{
  click: [row: BedTile]
  manage: [row: BedTile]
}>()

const { label: statusLabel } = useDict('bed_status')

const severityBadgeColor: Record<string, string> = {
  CRITICAL: 'danger',
  URGENT: 'warning',
  GENERAL: 'info',
}

const tileClass = computed(() => `bed-tile--${props.row.status.toLowerCase()}`)

const isOccupied = computed(() => props.row.status === 'OCCUPIED')
const isMaintenance = computed(() => props.row.status === 'MAINTENANCE')
const isCriticalPatient = computed(() => props.row.patient?.severity === 'CRITICAL')

/** 维护中床位不可跳转监护页（管理入口仍可用） */
function handleTileClick() {
  if (!isMaintenance.value) {
    emit('click', props.row)
  }
}
</script>

<template>
  <div
    class="bed-tile"
    :class="[tileClass, { 'is-disabled': isMaintenance }]"
    role="button"
    tabindex="0"
    @click="handleTileClick"
  >
    <span
      class="bed-tile__manage"
      role="button"
      tabindex="-1"
      @click.stop="$emit('manage', row)"
    >
      管理
    </span>
    <span v-if="isCriticalPatient" class="bed-tile__critical-dot" />

    <template v-if="isOccupied">
      <!-- 小人图标（SVG） -->
      <svg
        class="bed-tile__icon"
        viewBox="0 0 40 40"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <circle cx="20" cy="13" r="5" fill="currentColor" opacity="0.85" />
        <path
          d="M8 34 C 8 25, 14 21, 20 21 C 26 21, 32 25, 32 34 Z"
          fill="currentColor"
          opacity="0.85"
        />
      </svg>
    </template>
    <template v-else-if="row.status === 'MAINTENANCE'">
      <svg
        class="bed-tile__icon"
        viewBox="0 0 40 40"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <path
          d="M24 8 L16 20 L20 24 L12 36"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        />
      </svg>
    </template>
    <template v-else>
      <!-- 空床图标（床架+床垫） -->
      <svg
        class="bed-tile__icon"
        viewBox="0 0 40 40"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
      >
        <rect x="6" y="18" width="28" height="10" rx="1" stroke="currentColor" stroke-width="2" />
        <path
          d="M6 18 L6 30 M34 18 L34 30 M10 30 L10 34 M30 30 L30 34"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
        />
        <rect x="8" y="14" width="6" height="4" rx="1" stroke="currentColor" stroke-width="1.5" />
      </svg>
    </template>

    <div class="bed-tile__meta">
      <span class="bed-tile__bedno">{{ row.bedNo.split(' ').at(-1) ?? row.bedNo }}</span>
      <el-tag
        v-if="isOccupied && row.patient"
        :type="severityBadgeColor[row.patient.severity]"
        size="small"
        effect="plain"
        class="bed-tile__severity"
      >
        {{ row.patient.name }}
      </el-tag>
      <span v-else class="bed-tile__status-text">{{ statusLabel(row.status) }}</span>
    </div>
  </div>
</template>

<style scoped lang="scss">
.bed-tile {
  --tile-bg: var(--el-color-success-light-9);
  --tile-fg: var(--el-color-success);
  --tile-border: var(--el-color-success-light-5);
  --tile-shadow: 0 1px 2px rgb(16 185 129 / 18%);

  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  width: 72px;
  min-width: 72px;
  padding: 10px 6px 6px;
  border-radius: 10px;
  border: 1px solid var(--tile-border);
  background: var(--tile-bg);
  color: var(--tile-fg);
  cursor: pointer;
  position: relative;
  transition:
    transform 0.12s ease,
    box-shadow 0.12s ease;
  box-shadow: var(--tile-shadow);

  &:hover:not(.is-disabled) {
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgb(0 0 0 / 10%);
  }

  &.is-disabled {
    cursor: not-allowed;
    opacity: 0.6;
  }

  // 已占用（绿）
  &--occupied {
    --tile-bg: rgb(16 185 129 / 10%);
    --tile-fg: #059669;
    --tile-border: rgb(16 185 129 / 30%);
    --tile-shadow: 0 1px 2px rgb(16 185 129 / 18%);
  }

  // 维护中（紫）
  &--maintenance {
    --tile-bg: rgb(139 92 246 / 12%);
    --tile-fg: #7c3aed;
    --tile-border: rgb(139 92 246 / 35%);
    --tile-shadow: 0 1px 2px rgb(139 92 246 / 18%);
  }

  // 空床（灰）
  &--available {
    --tile-bg: var(--el-fill-color-light);
    --tile-fg: var(--el-text-color-placeholder);
    --tile-border: var(--el-border-color-lighter);
    --tile-shadow: none;
  }
}

.bed-tile__manage {
  position: absolute;
  top: 4px;
  left: 4px;
  padding: 1px 6px;
  font-size: 10px;
  line-height: 16px;
  color: #fff;
  background: var(--el-color-primary);
  border-radius: 8px;
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.12s ease;
}

.bed-tile:hover .bed-tile__manage {
  opacity: 1;
}

.bed-tile__critical-dot {
  position: absolute;
  top: 4px;
  right: 4px;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--el-color-danger);
  box-shadow: 0 0 0 2px #fff;
}

.bed-tile__icon {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
}

.bed-tile__meta {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  width: 100%;
}

.bed-tile__bedno {
  font-size: 11px;
  font-weight: 600;
  color: var(--tile-fg);
  line-height: 1;
}

.bed-tile__severity {
  max-width: 66px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 10px;
  padding: 0 4px;
  height: 18px;
}

.bed-tile__status-text {
  font-size: 10px;
  color: var(--tile-fg);
  opacity: 0.85;
}
</style>
