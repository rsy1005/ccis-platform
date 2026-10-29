<script setup lang="ts">
import type {
  QualityBoardData,
  QualityLevel,
  QualityTaskRow,
  QualityTaskStatus,
} from './types/quality-board'
import {
  CircleCheck,
  DataAnalysis,
  Microphone,
  Timer,
  WarningFilled,
} from '@element-plus/icons-vue'
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { mockQualityBoard } from '@/mocks/quality-board-mock'
import QualitySourceDonut from './components/QualitySourceDonut.vue'
import QualityTrendBars from './components/QualityTrendBars.vue'

const KPI_ICONS = {
  closedRate: CircleCheck,
  onTimeRate: Timer,
  foundCount: WarningFilled,
}

const LEVEL_CLASS: Record<QualityLevel, string> = {
  '1 级 严重': 'level-tag--high',
  '2 级 一般': 'level-tag--medium',
  '3 级 轻微': 'level-tag--low',
}

const STATUS_CLASS: Record<QualityTaskStatus, string> = {
  整改中: 'status-tag--rectifying',
  待整改: 'status-tag--pending',
  待复评: 'status-tag--review',
}

const router = useRouter()

const data = ref<QualityBoardData | null>(null)
const loading = ref(false)
const keyword = ref('')
const sourceFilter = ref('全部来源')
const levelFilter = ref('全部级别')
const statusFilter = ref('全部状态')
const overdueOnly = ref(false)
const detailVisible = ref(false)
const selected = ref<QualityTaskRow | null>(null)

const summary = computed(() => data.value?.summary ?? { total: 0, closed: 0, overdueOpen: 0 })
const kpis = computed(() => data.value?.kpis ?? [])
const sources = computed(() => data.value?.sources ?? [])
const trend = computed(() => data.value?.trend ?? [])
const tasks = computed(() => data.value?.tasks ?? [])
const sourceOptions = computed(() => data.value?.sourceOptions ?? [])
const levelOptions = computed(() => data.value?.levelOptions ?? [])
const statusOptions = computed(() => data.value?.statusOptions ?? [])

const filteredTasks = computed(() => {
  const key = keyword.value.trim().toLowerCase()
  return tasks.value.filter((task) => {
    if (key) {
      const text = `${task.id} ${task.title} ${task.owner}`.toLowerCase()
      if (!text.includes(key)) {
        return false
      }
    }
    if (sourceFilter.value !== '全部来源' && task.source !== sourceFilter.value) {
      return false
    }
    if (levelFilter.value !== '全部级别' && task.level !== levelFilter.value) {
      return false
    }
    if (statusFilter.value !== '全部状态' && task.status !== statusFilter.value) {
      return false
    }
    if (overdueOnly.value && !task.overdue) {
      return false
    }
    return true
  })
})

async function load() {
  loading.value = true
  try {
    data.value = await mockQualityBoard()
  } finally {
    loading.value = false
  }
}

function openDetail(row: QualityTaskRow) {
  selected.value = row
  detailVisible.value = true
}

function goReports() {
  void router.push('/medical-quality/reports')
}

/** 规则预警来源的整改任务可前往消息中心查看关联提醒 */
function goRelatedWarnings() {
  if (!selected.value) {
    return
  }
  detailVisible.value = false
  void router.push({ path: '/warning/messages', query: { category: '预警' } })
}

onMounted(() => {
  void load()
})
</script>

<template>
  <section v-loading="loading" class="board-page">
    <header class="page-head">
      <div>
        <h1 class="page-head__title">质控整改看板</h1>
        <p class="page-head__subtitle">发现问题 → 整改派发 → 整改督导 → 统计复盘</p>
      </div>
      <el-button @click="goReports">
        <el-icon><DataAnalysis /></el-icon>
        业务统计报表
      </el-button>
    </header>

    <div class="kpi-grid">
      <article v-for="item in kpis" :key="item.key" class="kpi-card">
        <span class="kpi-card__icon">
          <el-icon><component :is="KPI_ICONS[item.key]" /></el-icon>
        </span>
        <div class="kpi-card__body">
          <p class="kpi-card__label">{{ item.label }}</p>
          <p class="kpi-card__value">
            {{ item.value }}<span class="kpi-card__suffix">{{ item.suffix }}</span>
          </p>
          <p class="kpi-card__hint">{{ item.hint }}</p>
        </div>
      </article>
    </div>

    <section class="panel summary-panel">
      <div class="panel__head">
        <h2 class="panel__title">整改任务总览</h2>
        <span class="summary-panel__badge">本视图演示数据</span>
      </div>
      <p class="summary-panel__line">
        共 {{ summary.total }} 条质量问题，已销号 {{ summary.closed }} 条，当前超期未销号
        {{ summary.overdueOpen }} 条。
      </p>
      <p class="summary-panel__hint">
        超期为「未销号且已过整改期限」的实时计算结果，不作为状态保存。
      </p>
    </section>

    <div class="chart-grid">
      <section class="panel">
        <h2 class="panel__title">问题来源分布</h2>
        <QualitySourceDonut :slices="sources" />
      </section>

      <section class="panel">
        <h2 class="panel__title">近 8 周发现与销号趋势</h2>
        <QualityTrendBars :points="trend" />
      </section>
    </div>

    <section class="panel task-panel">
      <h2 class="panel__title">整改任务列表</h2>

      <div class="task-filter">
        <el-input
          v-model="keyword"
          class="task-filter__search"
          placeholder="如 ZG02600001、DNT"
          clearable
        >
          <template #suffix>
            <el-icon><Microphone /></el-icon>
          </template>
        </el-input>

        <el-select v-model="sourceFilter" class="task-filter__select">
          <el-option value="全部来源" label="全部来源" />
          <el-option v-for="item in sourceOptions" :key="item" :value="item" :label="item" />
        </el-select>

        <el-select v-model="levelFilter" class="task-filter__select">
          <el-option value="全部级别" label="全部级别" />
          <el-option v-for="item in levelOptions" :key="item" :value="item" :label="item" />
        </el-select>

        <el-select v-model="statusFilter" class="task-filter__select">
          <el-option value="全部状态" label="全部状态" />
          <el-option v-for="item in statusOptions" :key="item" :value="item" :label="item" />
        </el-select>

        <el-checkbox v-model="overdueOnly">只看逾期</el-checkbox>
      </div>

      <el-table :data="filteredTasks" class="task-table">
        <el-table-column prop="id" label="整改编号" width="128" />
        <el-table-column label="问题" min-width="280">
          <template #default="{ row }: { row: QualityTaskRow }">
            <div class="task-problem">
              <p class="task-problem__title">{{ row.title }}</p>
              <p class="task-problem__desc">{{ row.description }}</p>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="source" label="来源" width="120" />
        <el-table-column label="级别" width="110">
          <template #default="{ row }: { row: QualityTaskRow }">
            <span class="level-tag" :class="LEVEL_CLASS[row.level]">{{ row.level }}</span>
          </template>
        </el-table-column>
        <el-table-column label="责任人" min-width="170">
          <template #default="{ row }: { row: QualityTaskRow }">
            <div class="task-owner">
              <span class="task-owner__name">{{ row.owner }}</span>
              <span class="task-owner__dept">{{ row.department }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column prop="foundAt" label="发现时间" width="160" />
        <el-table-column label="截止时间" width="176">
          <template #default="{ row }: { row: QualityTaskRow }">
            <div class="task-due">
              <span>{{ row.dueAt }}</span>
              <span v-if="row.overdue" class="overdue-tag">已逾期</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="110">
          <template #default="{ row }: { row: QualityTaskRow }">
            <span class="status-tag" :class="STATUS_CLASS[row.status]">{{ row.status }}</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="96" align="right">
          <template #default="{ row }: { row: QualityTaskRow }">
            <el-button link type="primary" @click="openDetail(row)">整改详情</el-button>
          </template>
        </el-table-column>
      </el-table>

      <el-empty
        v-if="!filteredTasks.length"
        description="暂无符合条件的整改任务"
        :image-size="60"
      />
    </section>

    <el-dialog v-model="detailVisible" title="整改任务详情" width="620px">
      <template v-if="selected">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="整改编号">{{ selected.id }}</el-descriptions-item>
          <el-descriptions-item label="来源">{{ selected.source }}</el-descriptions-item>
          <el-descriptions-item label="级别">
            <span class="level-tag" :class="LEVEL_CLASS[selected.level]">{{ selected.level }}</span>
          </el-descriptions-item>
          <el-descriptions-item label="状态">
            <span class="status-tag" :class="STATUS_CLASS[selected.status]">
              {{ selected.status }}
            </span>
          </el-descriptions-item>
          <el-descriptions-item label="责任人">{{ selected.owner }}</el-descriptions-item>
          <el-descriptions-item label="所属科室">{{ selected.department }}</el-descriptions-item>
          <el-descriptions-item label="发现时间">{{ selected.foundAt }}</el-descriptions-item>
          <el-descriptions-item label="截止时间">{{ selected.dueAt }}</el-descriptions-item>
        </el-descriptions>

        <div class="detail-problem">
          <p class="detail-problem__title">{{ selected.title }}</p>
          <p class="detail-problem__desc">{{ selected.description }}</p>
        </div>
      </template>

      <template #footer>
        <el-button @click="detailVisible = false">关闭</el-button>
        <el-button
          v-if="selected?.source === '规则预警'"
          type="primary"
          plain
          @click="goRelatedWarnings"
        >
          查看相关消息
        </el-button>
        <el-button v-if="selected?.source === '规则预警'" type="primary" @click="goReports">
          查看业务统计
        </el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped lang="scss">
.board-page {
  min-height: 100%;
  padding: 22px 26px 32px;
  color: var(--color-text);
  background: var(--color-bg-page);
}

.page-head {
  display: flex;
  gap: 16px;
  align-items: center;
  justify-content: space-between;
}

.page-head__title {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  line-height: 1.3;
}

.page-head__subtitle {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  margin-top: 18px;
}

.kpi-card {
  display: flex;
  gap: 14px;
  align-items: center;
  padding: 18px 20px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.kpi-card__icon {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  color: var(--color-primary);
  font-size: 20px;
  background: var(--color-primary-soft);
  border-radius: 10px;
}

.kpi-card__body {
  min-width: 0;
}

.kpi-card__label {
  margin: 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.kpi-card__value {
  margin: 4px 0 0;
  color: var(--color-text);
  font-size: 26px;
  font-weight: 600;
  line-height: 1.1;
}

.kpi-card__suffix {
  margin-left: 2px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
  font-weight: 500;
}

.kpi-card__hint {
  margin: 6px 0 0;
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.panel {
  padding: 16px 18px 18px;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.panel__head {
  display: flex;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
}

.panel__title {
  display: flex;
  gap: 8px;
  align-items: center;
  margin: 0 0 12px;
  font-size: var(--font-size-base);
  font-weight: 600;
}

.panel__title::before {
  width: 3px;
  height: 14px;
  background: var(--color-primary);
  border-radius: 2px;
  content: '';
}

.summary-panel {
  margin-top: 16px;
}

.summary-panel__badge {
  margin-bottom: 12px;
  padding: 2px 8px;
  color: var(--color-primary);
  font-size: 11px;
  background: var(--color-primary-soft);
  border-radius: 4px;
}

.summary-panel__line {
  margin: 0;
  font-size: var(--font-size-sm);
}

.summary-panel__hint {
  margin: 8px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.chart-grid {
  display: grid;
  grid-template-columns: minmax(0, 0.9fr) minmax(0, 1.5fr);
  gap: 16px;
  margin-top: 16px;
}

.task-panel {
  margin-top: 16px;
}

.task-filter {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  margin-bottom: 14px;
}

.task-filter__search {
  width: 260px;
}

.task-filter__select {
  width: 150px;
}

.task-table :deep(.el-table__cell) {
  vertical-align: top;
}

.task-problem {
  min-width: 0;
}

.task-problem__title {
  margin: 0;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.task-problem__desc {
  margin: 4px 0 0;
  color: var(--color-text-secondary);
  font-size: 11px;
  line-height: 1.5;
}

.task-owner {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.task-owner__name {
  font-size: var(--font-size-sm);
}

.task-owner__dept {
  color: var(--color-text-placeholder);
  font-size: 11px;
}

.task-due {
  display: flex;
  flex-direction: column;
  gap: 4px;
  align-items: flex-start;
  font-size: var(--font-size-sm);
}

.overdue-tag {
  padding: 1px 6px;
  color: var(--color-danger);
  font-size: 11px;
  background: var(--color-danger-bg);
  border-radius: 4px;
}

.level-tag,
.status-tag {
  display: inline-block;
  padding: 1px 8px;
  font-size: 11px;
  line-height: 1.6;
  white-space: nowrap;
  border-radius: 4px;
}

.level-tag--high {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.level-tag--medium {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.level-tag--low {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.status-tag--rectifying {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.status-tag--pending {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.status-tag--review {
  color: var(--chart-4);
  background: color-mix(in srgb, var(--chart-4) 12%, transparent);
}

.detail-problem {
  margin-top: 16px;
  padding: 12px 14px;
  background: var(--color-bg-muted);
  border-radius: 6px;
}

.detail-problem__title {
  margin: 0;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.detail-problem__desc {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  line-height: 1.6;
}

@media (max-width: 1280px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .chart-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
