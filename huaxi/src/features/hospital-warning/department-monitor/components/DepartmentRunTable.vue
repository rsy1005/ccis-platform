<script setup lang="ts">
import type {
  BedOccupancyRow,
  DepartmentMonitorTab,
  DepartmentRunRow,
  IcuAlertRow,
  IcuAlertStatus,
} from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { ICU_ALERT_STATUS_LABELS } from '@/features/hospital-warning/department-monitor/constants/department-monitor-theme'

defineProps<{
  activeTab: DepartmentMonitorTab
  runRows: DepartmentRunRow[]
  bedRows: BedOccupancyRow[]
  icuAlerts: IcuAlertRow[]
}>()

const emit = defineEmits<{
  /** 点击预警数，进入消息中心 */
  alertsClick: [departmentName: string]
  /** 点击患者姓名，打开患者档案 */
  patientClick: [patientId: number]
  /** 点击科室名称，打开科室详情 */
  departmentClick: [departmentKey: string]
}>()

const STATUS_TONES: Record<IcuAlertStatus, string> = {
  pending: 'status--danger',
  processing: 'status--warning',
  handled: 'status--success',
}
</script>

<template>
  <div class="table-panel">
    <table v-if="activeTab === 'linkage' || activeTab === 'icu'" class="data-table">
      <thead>
        <tr>
          <th>科室</th>
          <th>院区</th>
          <th>总床</th>
          <th>在床</th>
          <th>预警</th>
          <th>在床率</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in runRows" :key="row.key">
          <td>
            <button
              type="button"
              class="cell-title cell-link"
              @click="emit('departmentClick', row.key)"
            >
              {{ row.name }}
            </button>
          </td>
          <td>{{ row.campus }}</td>
          <td class="cell-number">{{ row.totalBeds }}</td>
          <td class="cell-number">{{ row.occupiedBeds }}</td>
          <td>
            <button
              v-if="row.alerts > 0"
              type="button"
              class="alert-badge"
              :title="`查看${row.name}预警消息`"
              @click="emit('alertsClick', row.name)"
            >
              {{ row.alerts }}
            </button>
            <span v-else class="alert-badge alert-badge--empty">0</span>
          </td>
          <td class="cell-number">{{ row.occupancyRate }}%</td>
        </tr>
      </tbody>
    </table>

    <table v-else-if="activeTab === 'beds'" class="data-table">
      <thead>
        <tr>
          <th>科室</th>
          <th>总床</th>
          <th>占用</th>
          <th>预留</th>
          <th>空床</th>
          <th>占用率</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in bedRows" :key="row.key">
          <td>
            <button
              type="button"
              class="cell-title cell-link"
              @click="emit('departmentClick', row.key)"
            >
              {{ row.name }}
            </button>
            <span class="cell-sub">{{ row.campus }}</span>
          </td>
          <td class="cell-number">{{ row.totalBeds }}</td>
          <td class="cell-number">{{ row.occupied }}</td>
          <td class="cell-number">{{ row.reserved }}</td>
          <td class="cell-number">{{ row.empty }}</td>
          <td class="cell-number">{{ row.occupancyRate }}%</td>
        </tr>
      </tbody>
    </table>

    <table v-else class="data-table">
      <thead>
        <tr>
          <th>患者</th>
          <th>预警</th>
          <th>评分</th>
          <th>状态</th>
          <th>时间</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in icuAlerts" :key="row.id">
          <td>
            <button type="button" class="patient-link" @click="emit('patientClick', row.patientId)">
              {{ row.patientName }}
            </button>
          </td>
          <td>{{ row.alert }}</td>
          <td class="cell-number">{{ row.score }}</td>
          <td>
            <span class="status" :class="STATUS_TONES[row.status]">{{
              ICU_ALERT_STATUS_LABELS[row.status]
            }}</span>
          </td>
          <td class="cell-number">{{ row.occurredAt }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped lang="scss">
.table-panel {
  overflow-x: auto;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.data-table {
  width: 100%;
  min-width: 640px;
  border-collapse: collapse;
}

.data-table th {
  height: 38px;
  padding: 0 16px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  font-weight: 500;
  text-align: left;
  white-space: nowrap;
  background: var(--color-bg-muted);
  border-bottom: 1px solid var(--color-border);
}

.data-table td {
  height: 52px;
  padding: 0 16px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
  border-bottom: 1px solid var(--color-border-light);
}

.data-table tbody tr:last-child td {
  border-bottom: none;
}

.data-table tbody tr:hover td {
  background: var(--color-bg-muted);
}

.cell-title {
  display: block;
  color: var(--color-text);
  font-weight: 600;
}

.cell-link {
  padding: 0;
  font: inherit;
  font-weight: 600;
  text-align: left;
  background: transparent;
  border: none;
  cursor: pointer;
}

.cell-link:hover {
  color: var(--color-primary);
  text-decoration: underline;
}

.cell-sub {
  display: block;
  margin-top: 2px;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.cell-number {
  color: var(--color-text);
  font-variant-numeric: tabular-nums;
}

.alert-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 18px;
  height: 18px;
  padding: 0 4px;
  color: var(--color-text-inverse);
  font-size: 10px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  background: var(--color-danger);
  border: none;
  border-radius: 999px;
  cursor: pointer;
}

.alert-badge--empty {
  color: var(--color-text-placeholder);
  cursor: default;
  background: var(--color-bg-hover);
}

.patient-link {
  padding: 0;
  color: var(--color-primary);
  font: inherit;
  font-weight: 600;
  background: transparent;
  border: none;
  cursor: pointer;
}

.patient-link:hover {
  text-decoration: underline;
}

.status {
  display: inline-block;
  padding: 1px 8px;
  font-size: 11px;
  border-radius: 999px;
}

.status--danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.status--warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.status--success {
  color: var(--color-success);
  background: var(--color-success-bg);
}
</style>
