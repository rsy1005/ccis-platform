<script setup lang="ts">
import type { IcuBedRow } from '@/shared/api/icu-api'
import { ElMessageBox } from 'element-plus'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useDict } from '@/composables/useDict'
import BedCard from '@/features/county-critical-care/critical-care/components/BedCard.vue'
import { fetchIcuBeds, tickIcuSnapshot } from '@/shared/api/icu-api'
import { formatDate } from '@/utils/format-date'
import { formatGender } from '@/utils/gender'

const { label: statusLabel, color: statusColor } = useDict('icu_bed_status')

type FilterKey = 'ALL' | 'STABLE' | 'ATTENTION' | 'CRITICAL'

const FILTER_TABS: Array<{ key: FilterKey; label: string; statusFilter?: string }> = [
  { key: 'ALL', label: '全部' },
  { key: 'STABLE', label: '平稳', statusFilter: 'STABLE' },
  { key: 'ATTENTION', label: '关注', statusFilter: 'ATTENTION' },
  { key: 'CRITICAL', label: '危重', statusFilter: 'CRITICAL' },
]

const beds = ref<IcuBedRow[]>([])
const loading = ref(false)
const filterKey = ref<FilterKey>('ALL')
let tickTimer: ReturnType<typeof setInterval> | null = null

async function loadBeds() {
  loading.value = true
  try {
    beds.value = await fetchIcuBeds()
  } finally {
    loading.value = false
  }
}

function startTick() {
  tickTimer = setInterval(async () => {
    try {
      const fresh = await tickIcuSnapshot(beds.value)
      beds.value = fresh
    } catch {
      // 实时更新失败不影响页面展示
    }
  }, 3000)
}

function stopTick() {
  if (tickTimer) {
    clearInterval(tickTimer)
    tickTimer = null
  }
}

onMounted(() => {
  void loadBeds()
  startTick()
})

onBeforeUnmount(() => {
  stopTick()
})

const filteredBeds = computed(() => {
  if (filterKey.value === 'ALL') {
    return beds.value
  }
  return beds.value.filter((b) => b.status === filterKey.value)
})

const stats = computed(() => {
  const stable = beds.value.filter((b) => b.status === 'STABLE').length
  const attention = beds.value.filter((b) => b.status === 'ATTENTION').length
  const critical = beds.value.filter((b) => b.status === 'CRITICAL').length
  const empty = beds.value.filter((b) => b.status === 'EMPTY').length
  return { stable, attention, critical, empty, total: beds.value.length }
})

function statusTagType(c: string) {
  if (c === 'red') {
    return 'danger'
  }
  if (c === 'orange') {
    return 'warning'
  }
  if (c === 'green') {
    return 'success'
  }
  return 'info'
}

function handleCardClick(row: IcuBedRow) {
  if (row.status === 'EMPTY') {
    return
  }
  const lastTime = formatDate(row.lastUpdate, 'HH:mm:ss')
  ElMessageBox.alert(
    `诊断：${row.diagnosis}
生命体征：HR ${row.vitals.hr}bpm · SpO₂ ${row.vitals.spo2}% · RR ${row.vitals.rr}/分 · NIBP ${row.vitals.nibp} · NEWS ${row.vitals.news}
最近采集：${lastTime}`,
    `${row.bedNo} · ${row.patientName}（${row.age}岁 ${row.gender}）`,
    { confirmButtonText: '知道了', showCancelButton: false },
  )
}
</script>

<template>
  <section v-loading="loading" class="feature-page critical-care-view">
    <header class="cc-header">
      <div class="cc-header__title">
        <h1 class="page-title">重症监护</h1>
        <p class="cc-header__subtitle">
          ICU 床位监护视图（演示原型，B1 位置） · 共 {{ stats.total }} 床位 · 平稳
          <strong>{{ stats.stable }}</strong> · 关注 <strong>{{ stats.attention }}</strong> · 危重
          <strong>{{ stats.critical }}</strong> · 空床 <strong>{{ stats.empty }}</strong>
        </p>
      </div>
      <div class="cc-header__live">
        <span class="cc-live-dot" />
        实时数据 · 每 3 秒刷新
      </div>
    </header>

    <!-- 床位卡片网格 -->
    <div class="cc-grid">
      <BedCard
        v-for="row in filteredBeds"
        :key="row.id"
        :row="row"
        class="cc-grid__item"
        @click="handleCardClick"
      />
    </div>

    <!-- 状态筛选 tab -->
    <div class="cc-tabs">
      <button
        v-for="tab in FILTER_TABS"
        :key="tab.key"
        type="button"
        class="cc-tab"
        :class="{ 'is-active': filterKey === tab.key }"
        @click="filterKey = tab.key"
      >
        <span class="cc-tab__label">{{ tab.label }}</span>
        <span class="cc-tab__count">
          {{
            tab.statusFilter
              ? beds.filter((b) => b.status === tab.statusFilter).length
              : beds.length
          }}
        </span>
      </button>
    </div>

    <!-- 体征一览表 -->
    <section class="cc-table">
      <header class="cc-table__header">
        <h2>体征一览</h2>
        <span class="cc-table__hint">点击表格任意行可跳转床旁详情</span>
      </header>
      <el-table
        :data="filteredBeds.filter((b) => b.status !== 'EMPTY')"
        stripe
        size="default"
        @row-click="handleCardClick"
      >
        <el-table-column prop="bedNo" label="床位" width="120" />
        <el-table-column label="患者" width="160">
          <template #default="{ row }">
            {{ row.patientName }} · {{ row.age }}岁 {{ formatGender(row.gender) }}
          </template>
        </el-table-column>
        <el-table-column prop="diagnosis" label="诊断" min-width="180" show-overflow-tooltip />
        <el-table-column label="HR" width="80" align="center">
          <template #default="{ row }">{{ row.vitals.hr }}</template>
        </el-table-column>
        <el-table-column label="SpO₂" width="80" align="center">
          <template #default="{ row }">{{ row.vitals.spo2 }}%</template>
        </el-table-column>
        <el-table-column label="RR" width="80" align="center">
          <template #default="{ row }">{{ row.vitals.rr }}</template>
        </el-table-column>
        <el-table-column label="NIBP" width="110" align="center">
          <template #default="{ row }">{{ row.vitals.nibp }}</template>
        </el-table-column>
        <el-table-column label="NEWS" width="80" align="center">
          <template #default="{ row }">
            <span
              class="cc-news"
              :class="{
                'cc-news--critical': row.vitals.news >= 7,
                'cc-news--attention': row.vitals.news >= 4 && row.vitals.news < 7,
              }"
            >
              {{ row.vitals.news }}
            </span>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag :type="statusTagType(statusColor(row.status) ?? '')" size="small">
              {{ statusLabel(row.status) ?? row.status }}
            </el-tag>
          </template>
        </el-table-column>
      </el-table>
    </section>
  </section>
</template>

<style scoped lang="scss">
.critical-care-view {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  padding-bottom: var(--spacing-xl);
}

.cc-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: var(--spacing-md);

  &__title {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  &__subtitle {
    margin: 0;
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }

  &__live {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 14px;
    background: var(--el-color-primary-light-9);
    color: var(--el-color-primary);
    font-size: var(--font-size-xs);
    white-space: nowrap;
  }
}

.cc-live-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--el-color-primary);
  animation: blink 1.4s ease-in-out infinite;
}

@keyframes blink {
  0%,
  100% {
    opacity: 1;
  }
  50% {
    opacity: 0.3;
  }
}

.cc-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: var(--spacing-md);

  &__item {
    min-width: 0;
  }
}

.cc-tabs {
  display: flex;
  gap: var(--spacing-sm);
  padding: var(--spacing-sm);
  border-radius: var(--border-radius-base);
  background: var(--color-bg-container);
}

.cc-tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border: none;
  border-radius: 16px;
  background: transparent;
  color: var(--el-text-color-regular);
  cursor: pointer;
  font-size: var(--font-size-sm);
  transition: background 0.15s;

  &:hover {
    background: var(--el-fill-color);
  }

  &.is-active {
    background: var(--el-color-primary);
    color: #fff;

    .cc-tab__count {
      background: rgb(255 255 255 / 28%);
      color: #fff;
    }
  }

  &__label {
    font-weight: 500;
  }

  &__count {
    min-width: 20px;
    padding: 0 6px;
    border-radius: 10px;
    background: var(--el-fill-color-light);
    color: var(--el-text-color-secondary);
    font-size: 11px;
    line-height: 18px;
    text-align: center;
  }
}

.cc-table {
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  padding: var(--spacing-md) var(--spacing-lg);
  border: 1px solid var(--el-border-color-lighter);

  &__header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    margin-bottom: var(--spacing-sm);

    h2 {
      margin: 0;
      font-size: var(--font-size-base);
      font-weight: 600;
    }
  }

  &__hint {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.cc-news {
  font-weight: 600;

  &--critical {
    color: var(--el-color-danger);
  }

  &--attention {
    color: var(--el-color-warning);
  }
}
</style>
