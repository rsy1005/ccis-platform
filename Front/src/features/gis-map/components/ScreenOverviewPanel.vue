<script setup lang="ts">
import type {
  NodeLoad,
  ScreenAlert,
  ScreenOverview,
  VehicleStatus,
} from '@/features/gis-map/types/screen-overview'
import { computed } from 'vue'
import AutoRollList from '@/features/gis-map/components/AutoRollList.vue'
import MonitorPanel from '@/features/gis-map/components/MonitorPanel.vue'
import { formatDate } from '@/utils/format-date'

/**
 * 监控大屏「新增数据」展示组件（可复用）：
 * 渲染聚合快照 GET /screen/overview 的四类数据项——
 * 运行统计 / 在岗医护 / 协作节点负荷 / 高优先级告警。
 * 数据缺失时统一显示「—」，不抛错、不阻塞既有面板。
 */
const props = defineProps<{
  /** 聚合快照；null 表示尚未获取到数据（骨架显示占位符） */
  overview: ScreenOverview | null
  /** nodeId → 节点名称映射（来自 gis-collab.json 主数据） */
  nodeNames?: Record<string, string>
  /** 只展示该前缀的节点负荷（如 'wy-' / 'df-'），与当前地图区域联动 */
  nodeIdPrefix?: string
}>()

const VEHICLE_META: Array<{ key: VehicleStatus; label: string; color: string }> = [
  { key: 'idle', label: '待命', color: '#059669' },
  { key: 'dispatching', label: '出车中', color: '#2563eb' },
  { key: 'onScene', label: '现场处置', color: '#ea580c' },
  { key: 'returning', label: '返程', color: '#0d9488' },
  { key: 'offline', label: '离线', color: '#94a3b8' },
]

const ALERT_LEVEL_COLOR: Record<ScreenAlert['level'], string> = {
  critical: '#dc2626',
  high: '#b45309',
}

const ALERT_SOURCE_LABEL: Record<ScreenAlert['source'], string> = {
  warning: '院内预警',
  dispatch: '急救调度',
  icu: '县域重症',
}

const stats = computed(() => props.overview?.dispatchStats ?? null)

const staffText = computed(() => {
  const staff = props.overview?.staffOnDuty
  if (!staff) {
    return '—'
  }
  return `${staff.doctors} 医生 / ${staff.nurses} 护士`
})

const staffHospital = computed(() => props.overview?.staffOnDuty?.hospitalName ?? '')

function responseText(seconds: number | undefined) {
  if (seconds === undefined || seconds < 0) {
    return '—'
  }
  const minutes = Math.floor(seconds / 60)
  const rest = seconds % 60
  if (minutes <= 0) {
    return `${rest} 秒`
  }
  return rest > 0 ? `${minutes} 分 ${rest} 秒` : `${minutes} 分`
}

/** 节点负荷：按前缀过滤后，负荷偏高优先、急诊数降序，最多展示 5 条 */
const nodeRows = computed<NodeLoad[]>(() => {
  const list = (props.overview?.nodeLoads ?? []).filter((item) =>
    props.nodeIdPrefix ? item.nodeId.startsWith(props.nodeIdPrefix) : true,
  )
  return [...list]
    .sort((a, b) => Number(b.tight) - Number(a.tight) || b.er - a.er)
    .slice(0, 5)
})

function nodeName(nodeId: string) {
  return props.nodeNames?.[nodeId] ?? nodeId
}

function occupancyPercent(rate: number | undefined) {
  if (rate === undefined || rate < 0 || rate > 1) {
    return '—'
  }
  return `${Math.round(rate * 100)}%`
}

const alertRows = computed(() =>
  (props.overview?.screenAlerts ?? []).map((alert) => ({
    ...alert,
    time: formatDate(alert.occurredAt, 'HH:mm'),
  })),
)

function alertSourceText(source: ScreenAlert['source']) {
  return ALERT_SOURCE_LABEL[source] ?? source
}
</script>

<template>
  <MonitorPanel title="实时运行总览" :scroll="false">
    <template #action>
      <span v-if="overview" class="screen-overview__updated">
        {{ formatDate(overview.serverTime, 'HH:mm:ss') }}
      </span>
    </template>

    <!-- 运行统计 -->
    <div class="screen-overview__stats">
      <div class="screen-overview__stat">
        <strong>{{ stats?.todayEvents ?? '—' }}</strong>
        <span>今日事件</span>
      </div>
      <div class="screen-overview__stat">
        <strong>{{ stats?.todayDispatched ?? '—' }}</strong>
        <span>今日出车</span>
      </div>
      <div class="screen-overview__stat">
        <strong>{{ stats?.todayClosed ?? '—' }}</strong>
        <span>今日结案</span>
      </div>
      <div class="screen-overview__stat">
        <strong>{{ responseText(stats?.avgResponseSeconds) }}</strong>
        <span>平均响应</span>
      </div>
    </div>

    <!-- 救护车状态分布 -->
    <div class="screen-overview__vehicles">
      <span
        v-for="meta in VEHICLE_META"
        :key="meta.key"
        class="screen-overview__vehicle"
      >
        <i :style="{ background: meta.color }" />
        {{ meta.label }}
        <em>{{ stats?.vehicleStatusCount[meta.key] ?? '—' }}</em>
      </span>
    </div>

    <!-- 在岗医护 -->
    <div class="screen-overview__staff">
      <span class="screen-overview__label">在岗医护</span>
      <strong>{{ staffText }}</strong>
      <span v-if="staffHospital" class="screen-overview__hospital">{{ staffHospital }}</span>
    </div>

    <!-- 协作节点负荷 -->
    <h4 class="screen-overview__section">协作节点负荷</h4>
    <div v-if="nodeRows.length" class="screen-overview__nodes">
      <div
        v-for="node in nodeRows"
        :key="node.nodeId"
        class="screen-overview__node"
        :class="{ 'is-tight': node.tight }"
      >
        <span class="screen-overview__node-name" :title="nodeName(node.nodeId)">
          {{ nodeName(node.nodeId) }}
        </span>
        <i v-if="node.tight" class="screen-overview__tight">负荷偏高</i>
        <span class="screen-overview__node-metric">急诊 {{ node.er }}</span>
        <span class="screen-overview__node-metric">余床 {{ node.bedsFree }}</span>
        <span class="screen-overview__node-metric">占用 {{ occupancyPercent(node.occupancyRate) }}</span>
      </div>
    </div>
    <p v-else class="screen-overview__empty">暂无节点负荷数据</p>

    <!-- 高优先级告警（自动上滚，营造实时推送的紧迫感） -->
    <h4 class="screen-overview__section">高优先级告警</h4>
    <AutoRollList v-if="alertRows.length" :gap="4">
      <div class="screen-overview__alerts">
        <div
          v-for="alert in alertRows"
          :key="alert.id"
          class="screen-overview__alert"
        >
          <i class="screen-overview__alert-dot" :style="{ background: ALERT_LEVEL_COLOR[alert.level] }" />
          <time class="screen-overview__alert-time">{{ alert.time }}</time>
          <span class="screen-overview__alert-text">
            <em>[{{ alertSourceText(alert.source) }}]</em>
            {{ alert.text }}
          </span>
        </div>
      </div>
    </AutoRollList>
    <p v-else class="screen-overview__empty">暂无高优先级告警</p>
  </MonitorPanel>
</template>

<style scoped lang="scss">
.screen-overview__updated {
  font-size: 0.85em;
  color: var(--gis-muted);
  font-variant-numeric: tabular-nums;
}

.screen-overview__stats {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 8px;
}

.screen-overview__stat {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 8px 4px;
  background: var(--gis-bg-mid);
  border: 1px solid var(--gis-line);
  border-radius: 4px;

  strong {
    font-size: 1.23em;
    font-weight: 600;
    line-height: 1.1;
    color: var(--gis-text);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }

  span {
    font-size: 0.85em;
    color: var(--gis-muted);
    white-space: nowrap;
  }
}

.screen-overview__vehicles {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 12px;
  padding: 8px 0;
  border-bottom: 1px solid var(--gis-line);
}

.screen-overview__vehicle {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 0.85em;
  color: var(--gis-muted);

  i {
    width: 8px;
    height: 8px;
    border-radius: 2px;
  }

  em {
    font-style: normal;
    color: var(--gis-text);
    font-weight: 600;
    font-variant-numeric: tabular-nums;
  }
}

.screen-overview__staff {
  display: flex;
  align-items: baseline;
  gap: 8px;
  padding: 8px 0 10px;
  border-bottom: 1px solid var(--gis-line);

  strong {
    color: var(--gis-text);
    font-variant-numeric: tabular-nums;
  }
}

.screen-overview__label,
.screen-overview__hospital {
  font-size: 0.85em;
  color: var(--gis-muted);
}

.screen-overview__section {
  margin: 8px 0 6px;
  font-size: 0.92em;
  font-weight: 600;
  color: var(--gis-muted);
}

.screen-overview__nodes {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.screen-overview__node {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 5px 8px;
  font-size: 0.85em;
  background: var(--gis-bg-mid);
  border-left: 2px solid var(--gis-line);
  border-radius: 4px;

  &.is-tight {
    border-left-color: #ea580c;
  }
}

.screen-overview__node-name {
  min-width: 0;
  overflow: hidden;
  color: var(--gis-text);
  white-space: nowrap;
  text-overflow: ellipsis;
}

.screen-overview__tight {
  flex: none;
  padding: 0 4px;
  font-size: 0.77em;
  font-style: normal;
  color: #ea580c;
  background: rgba(234, 88, 12, 0.12);
  border-radius: 3px;
}

.screen-overview__node-metric {
  margin-left: auto;
  flex: none;
  color: var(--gis-muted);
  font-variant-numeric: tabular-nums;

  & + & {
    margin-left: 8px;
  }
}

.screen-overview__alerts {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.screen-overview__alert {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 5px 8px;
  background: var(--gis-bg-mid);
  border-left: 2px solid var(--gis-line);
  border-radius: 4px;
}

.screen-overview__alert-dot {
  flex: none;
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.screen-overview__alert-time {
  flex: none;
  color: var(--gis-muted);
  font-variant-numeric: tabular-nums;
}

.screen-overview__alert-text {
  min-width: 0;
  font-size: 0.85em;
  color: var(--gis-text);

  em {
    font-style: normal;
    color: var(--gis-muted);
  }
}

.screen-overview__empty {
  margin: 0;
  flex: none;
  padding: 8px 0;
  font-size: 0.85em;
  text-align: center;
  color: var(--gis-muted);
}

/* body 转为裁切容器后，固定区块不参与收缩，仅告警区由 AutoRollList 占据剩余空间 */
.screen-overview__stats,
.screen-overview__vehicles,
.screen-overview__staff,
.screen-overview__section,
.screen-overview__nodes {
  flex: none;
}
</style>
