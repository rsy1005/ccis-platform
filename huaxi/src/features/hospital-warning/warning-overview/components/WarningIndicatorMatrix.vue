<script setup lang="ts">
import type { WarningIndicatorMatrix, WarningMatrixRow } from '../types/warning-overview'

interface Props {
  /** 指标矩阵数据 */
  data: WarningIndicatorMatrix
}

defineProps<Props>()

function cellClass(row: WarningMatrixRow, value: number | null) {
  if (value === null) {
    return 'is-empty'
  }
  return value > 0 ? `is-${row.tone}` : ''
}
</script>

<template>
  <div class="matrix">
    <div class="matrix__scroll">
      <table class="matrix__table">
        <thead>
          <tr>
            <th class="matrix__corner" scope="col">预警指标</th>
            <th v-for="date in data.dates" :key="date" class="matrix__date" scope="col">
              {{ date }}
            </th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in data.rows" :key="row.key">
            <th class="matrix__name" scope="row">
              <i class="matrix__dot" :class="`is-${row.tone}`" />
              {{ row.name }}
            </th>
            <td
              v-for="(value, index) in row.values"
              :key="`${row.key}-${index}`"
              class="matrix__cell"
              :class="cellClass(row, value)"
            >
              {{ value ?? '—' }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="matrix__foot">按日汇总 · 单位：条 · 处置完成为当日闭环数</p>
  </div>
</template>

<style scoped lang="scss">
.matrix {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.matrix__scroll {
  overflow-x: auto;
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
}

.matrix__table {
  width: 100%;
  border-collapse: collapse;
  white-space: nowrap;
}

.matrix__corner,
.matrix__date {
  padding: 6px 8px;
  font-size: 10px;
  font-weight: 500;
  color: var(--color-text-secondary);
  text-align: center;
  background: var(--color-bg-muted);
}

.matrix__corner {
  position: sticky;
  left: 0;
  z-index: 2;
  min-width: 96px;
  text-align: left;
  border-right: 1px solid var(--color-border);
}

.matrix__name {
  position: sticky;
  left: 0;
  z-index: 1;
  display: table-cell;
  padding: 6px 8px;
  font-size: 11px;
  font-weight: 500;
  color: var(--color-text);
  text-align: left;
  background: var(--color-bg-container);
  border-right: 1px solid var(--color-border);
}

.matrix__dot {
  display: inline-block;
  width: 6px;
  height: 6px;
  margin-right: 5px;
  border-radius: 50%;
  vertical-align: middle;
}

.matrix__dot.is-danger {
  background: var(--color-danger);
}

.matrix__dot.is-warning {
  background: var(--color-warning);
}

.matrix__dot.is-primary {
  background: var(--color-primary);
}

.matrix__dot.is-info {
  background: var(--color-info);
}

.matrix__dot.is-success {
  background: var(--color-success);
}

.matrix__cell {
  padding: 6px 8px;
  font-size: 11px;
  color: var(--color-text-placeholder);
  text-align: center;
  font-variant-numeric: tabular-nums;
  border-top: 1px solid var(--color-border-light);
}

.matrix__cell.is-danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.matrix__cell.is-warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.matrix__cell.is-primary {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.matrix__cell.is-info {
  color: var(--color-text-secondary);
  background: var(--color-info-bg);
}

.matrix__cell.is-success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.matrix__foot {
  margin: 0;
  color: var(--color-text-placeholder);
  font-size: 10px;
}
</style>
