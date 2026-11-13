<script setup lang="ts">
import type { EChartsOption } from 'echarts'
import type {
  NewsLevel,
  NewsRecord,
} from '@/features/emergency-dispatch/patient-detail/types/patient-detail'
import { computed, onMounted, ref, watch } from 'vue'
import DetailEmpty from '@/features/emergency-dispatch/patient-detail/components/DetailEmpty.vue'
import { CHART_COLORS, useECharts } from '@/shared/composables/use-echarts'
import { formatDate } from '@/utils/format-date'

interface LevelMeta {
  label: string
  color: string
}

const props = defineProps<{
  records: NewsRecord[]
  loading: boolean
  /** 请求失败时置位，用来区分「没有记录」和「加载失败」。 */
  failed?: boolean
}>()

const LEVEL_META: Record<NewsLevel, LevelMeta> = {
  low: { label: '低危（0-4 分）', color: CHART_COLORS.success },
  medium: { label: '中危（5-6 分）', color: CHART_COLORS.orange },
  high: { label: '高危（≥7 分）', color: CHART_COLORS.red },
}

/** 等级缺失或未收录时按低危渲染：这里抛错会中断整个 Tabs 的更新，导致点击切换失效。 */
function levelMeta(level: NewsLevel | undefined): LevelMeta {
  return LEVEL_META[level ?? 'low'] ?? LEVEL_META.low
}

/** 按时间正序绘制（传入记录为最新在前） */
const chronological = computed(() => [...props.records].reverse())

const yMax = computed(() => {
  const maxScore = Math.max(...chronological.value.map((record) => record.score))
  return Math.min(12, Math.max(9, maxScore + 1))
})

const chartEl = ref<HTMLElement | null>(null)
const { setOption } = useECharts(chartEl)

function buildOption(): EChartsOption {
  const times = chronological.value.map((record) => formatDate(record.scoredAt, 'MM-DD HH:mm'))
  const data = chronological.value.map((record) => ({
    value: record.score,
    itemStyle: {
      color: levelMeta(record.level).color,
      borderColor: '#ffffff',
      borderWidth: 1.5,
    },
    label: {
      show: true,
      position: 'top' as const,
      distance: 7,
      formatter: `${record.score}分`,
      color: levelMeta(record.level).color,
      fontWeight: 600 as const,
      fontSize: 11,
    },
  }))

  return {
    animationDuration: 400,
    tooltip: {
      trigger: 'axis',
      backgroundColor: '#ffffff',
      borderColor: CHART_COLORS.axisLine,
      borderWidth: 1,
      padding: [8, 12],
      textStyle: { color: CHART_COLORS.text, fontSize: 12 },
      formatter: (params) => {
        const index = Array.isArray(params) ? (params[0]?.dataIndex ?? 0) : 0
        const record = chronological.value[index]
        if (!record) {
          return ''
        }
        const level = levelMeta(record.level).label
        return `${formatDate(record.scoredAt, 'YYYY-MM-DD HH:mm')}<br/>NEWS ${record.score} 分 · ${level}`
      },
    },
    grid: { left: 40, right: 24, top: 28, bottom: 30 },
    xAxis: {
      type: 'category',
      data: times,
      boundaryGap: true,
      axisTick: { show: false },
      axisLine: { lineStyle: { color: CHART_COLORS.axisLine } },
      axisLabel: { color: CHART_COLORS.textPlaceholder, fontSize: 10 },
    },
    yAxis: {
      type: 'value',
      min: 0,
      max: yMax.value,
      interval: yMax.value <= 10 ? 1 : 2,
      axisLine: { show: false },
      axisTick: { show: false },
      splitLine: { lineStyle: { color: CHART_COLORS.splitLine } },
      axisLabel: { color: CHART_COLORS.textPlaceholder, fontSize: 10 },
    },
    series: [
      {
        name: 'NEWS 评分',
        type: 'line',
        data,
        smooth: 0.4,
        symbol: 'circle',
        symbolSize: 9,
        lineStyle: { width: 2.5, color: CHART_COLORS.primary },
        emphasis: { focus: 'series' },
        markArea: {
          silent: true,
          data: [
            [{ yAxis: 0, itemStyle: { color: CHART_COLORS.successBg } }, { yAxis: 4.5 }],
            [{ yAxis: 4.5, itemStyle: { color: CHART_COLORS.warningBg } }, { yAxis: 6.5 }],
            [{ yAxis: 6.5, itemStyle: { color: CHART_COLORS.dangerBg } }, { yAxis: yMax.value }],
          ],
        },
        markLine: {
          silent: true,
          symbol: 'none',
          data: [
            {
              yAxis: 7,
              lineStyle: { color: CHART_COLORS.red, type: 'dashed', width: 1 },
              label: {
                formatter: '高危阈值 7 分',
                color: CHART_COLORS.red,
                fontSize: 10,
                position: 'insideEndTop',
              },
            },
          ],
        },
      },
    ],
  }
}

function render() {
  if (props.records.length > 0) {
    setOption(buildOption())
  }
}

onMounted(render)

watch(
  () => [props.records, yMax.value] as const,
  () => render(),
)

function levelText(record: NewsRecord) {
  return levelMeta(record.level).label
}

function levelPillClass(record: NewsRecord) {
  if (record.level === 'high') {
    return 'pill--red'
  }
  if (record.level === 'medium') {
    return 'pill--orange'
  }
  return 'pill--green'
}
</script>

<template>
  <div v-loading="loading" class="news-panel">
    <template v-if="records.length > 0">
      <div ref="chartEl" class="news-panel__chart" />

      <div class="news-panel__legend">
        <span v-for="(meta, level) in LEVEL_META" :key="level" class="news-panel__legend-item">
          <i class="news-panel__legend-dot" :style="{ background: meta.color }" />
          {{ meta.label }}
        </span>
      </div>

      <div class="record-table news-panel__table">
        <el-table :data="records" row-key="id" border>
          <el-table-column label="评估时间" width="150">
            <template #default="{ row }">
              {{ formatDate(row.scoredAt, 'YYYY-MM-DD HH:mm') }}
            </template>
          </el-table-column>
          <el-table-column label="NEWS 得分" width="110" align="center">
            <template #default="{ row }">
              <span class="pill" :class="levelPillClass(row)">{{ row.score }} 分</span>
            </template>
          </el-table-column>
          <el-table-column label="分级" width="140">
            <template #default="{ row }">
              {{ levelText(row) }}
            </template>
          </el-table-column>
          <el-table-column prop="scorerName" label="评估人" width="110" />
          <el-table-column prop="note" label="评估说明" min-width="280" />
        </el-table>
      </div>
    </template>
    <DetailEmpty
      v-else-if="!loading"
      :description="props.failed ? '加载失败，请稍后重试' : '暂无 NEWS 评估记录'"
    />
  </div>
</template>

<style scoped lang="scss">
.news-panel {
  min-height: 200px;
}

.news-panel__chart {
  width: 100%;
  height: 280px;
}

.news-panel__legend {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm) var(--spacing-lg);
  justify-content: center;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.news-panel__legend-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.news-panel__legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.news-panel__table {
  margin-top: var(--spacing-lg);
  overflow: hidden;
  border-radius: var(--border-radius-lg);
}

.news-panel__table :deep(.el-table) {
  --el-table-header-bg-color: var(--color-bg-muted);
  --el-table-row-hover-bg-color: var(--color-bg-active);
  --el-table-border-color: var(--color-border);
  --el-table-header-text-color: var(--color-text-secondary);
  --el-table-text-color: var(--color-text);

  font-size: var(--font-size-sm);
}

.news-panel__table :deep(.el-table th.el-table__cell) {
  height: 44px;
  padding: 8px 0;
  font-weight: 600;
}

.news-panel__table :deep(.el-table td.el-table__cell) {
  padding: 14px 0;
}

.news-panel__table :deep(.el-table .cell) {
  padding: 0 12px;
  line-height: 1.5;
  word-break: break-word;
}

.pill {
  display: inline-flex;
  align-items: center;
  padding: 2px 8px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  white-space: nowrap;
  border-radius: var(--border-radius-sm);
}

.pill--red {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.pill--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.pill--green {
  color: var(--color-success);
  background: var(--color-success-bg);
}
</style>
