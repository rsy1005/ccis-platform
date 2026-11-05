<script setup lang="ts">
import type {
  AmbulanceRow,
  AmbulanceStatus,
} from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import { computed } from 'vue'
import MonitorPanel from '@/features/gis-map/components/MonitorPanel.vue'

const props = defineProps<{
  vehicles: AmbulanceRow[]
}>()

const STATUS_LABEL: Record<AmbulanceStatus, string> = {
  standby: '待命',
  dispatched: '出警中',
  on_scene: '现场处置',
  returning: '返程途中',
  offline: '离线',
  maintenance: '维保',
}

const buckets = computed(() => [
  {
    label: '出警中',
    count: props.vehicles.filter((v) => v.status === 'dispatched' || v.status === 'on_scene')
      .length,
  },
  {
    label: '空闲中',
    count: props.vehicles.filter((v) => v.status === 'standby').length,
  },
  {
    label: '不能调用',
    count: props.vehicles.filter(
      (v) => v.status === 'returning' || v.status === 'offline' || v.status === 'maintenance',
    ).length,
  },
])

function statusLabel(status: AmbulanceStatus) {
  return STATUS_LABEL[status]
}

function onDispatch(status: AmbulanceStatus) {
  return status === 'dispatched' || status === 'on_scene'
}
</script>

<template>
  <MonitorPanel title="车辆概览">
    <div class="vehicle-totals">
      <div v-for="b in buckets" :key="b.label" class="vehicle-total">
        <span>{{ b.label }}</span>
        <strong>{{ b.count }}</strong>
      </div>
    </div>
    <div class="vehicle-table">
      <table>
        <thead>
          <tr>
            <th>车辆状态</th>
            <th>派诊中</th>
            <th>车辆编号</th>
            <th>所属分站</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="v in vehicles.slice(0, 8)" :key="v.id">
            <td>{{ statusLabel(v.status) }}</td>
            <td :class="{ 'is-dispatch': onDispatch(v.status) }">
              {{ onDispatch(v.status) ? '是' : '否' }}
            </td>
            <td>{{ v.plateNo }}</td>
            <td>{{ v.hospitalName }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </MonitorPanel>
</template>

<style scoped lang="scss">
.vehicle-totals {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-bottom: 12px;
}

.vehicle-total {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 10px 0;
  background: var(--gis-bg-mid);
  border: 1px solid var(--gis-line);
  border-radius: 6px;

  span {
    font-size: 0.92em;
    color: var(--gis-muted);
  }

  strong {
    font-size: 1.69em;
    font-weight: 600;
    color: var(--gis-cyan);
    font-variant-numeric: tabular-nums;
  }
}

.vehicle-table {
  overflow-x: auto;

  table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.92em;
  }

  th {
    padding: 6px 8px;
    font-weight: 500;
    color: var(--gis-muted);
    text-align: left;
    border-bottom: 1px solid var(--gis-line);
  }

  td {
    padding: 6px 8px;
    color: var(--gis-text);
    border-bottom: 1px solid var(--gis-line);

    &.is-dispatch {
      color: var(--gis-cyan);
    }
  }
}
</style>
