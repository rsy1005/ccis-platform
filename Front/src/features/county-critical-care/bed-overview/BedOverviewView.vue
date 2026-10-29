<script setup lang="ts">
import type { BedOverview, BedTile, CriticalAlert, Severity } from '@/shared/api/bed-overview-api'
import { ElMessageBox } from 'element-plus'
import { computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useRequest } from '@/composables/useRequest'
import BedDeptRow from '@/features/county-critical-care/bed-overview/components/BedDeptRow.vue'
import { fetchBedOverview } from '@/shared/api/bed-overview-api'

const router = useRouter()

const { data, loading, execute } = useRequest<BedOverview, []>(fetchBedOverview)

onMounted(() => {
  void execute()
})

const stats = computed(() => data.value?.stats)
const hospitals = computed(() => data.value?.hospitals ?? [])
const alerts = computed(() => data.value?.alerts ?? [])
const vitals = computed(() => data.value?.vitals)
const monitor = computed(() => data.value?.monitor)

function severityBadgeColor(level: Severity) {
  if (level === 'CRITICAL') {
    return 'danger'
  }
  if (level === 'URGENT') {
    return 'warning'
  }
  return 'info'
}

function severityLabel(level: Severity) {
  if (level === 'CRITICAL') {
    return '危急'
  }
  if (level === 'URGENT') {
    return '紧急'
  }
  return '一般'
}

/** 点击床位直接进入床位监护页面（不再弹窗）。 */
function handleBedClick(bed: BedTile) {
  void router.push({ name: 'critical-grassroots-bed-monitor', params: { feedId: bed.id } })
}

function handleAlertClick(alert: CriticalAlert) {
  ElMessageBox.alert(
    `位置：${alert.location}\n等级：${severityLabel(alert.level)}\n时间：${alert.time}\n\n${alert.title}`,
    alert.title,
    { confirmButtonText: '知道了', showCancelButton: false },
  )
}
</script>

<template>
  <div v-loading="loading" class="feature-page bed-overview">
    <!-- 顶部全局统计 -->
    <section class="bo-header">
      <h1 class="page-title">床位全景</h1>
      <div v-if="stats" class="bo-header__stats">
        <div class="bo-stat">
          <div class="bo-stat__num">{{ stats.total }}</div>
          <div class="bo-stat__label">总床位</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num bo-stat__num--danger">{{ stats.occupied }}</div>
          <div class="bo-stat__label">已占用</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num bo-stat__num--success">{{ stats.available }}</div>
          <div class="bo-stat__label">空床</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num bo-stat__num--warning">{{ stats.cleaning }}</div>
          <div class="bo-stat__label">待清洁</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num bo-stat__num--gray">{{ stats.maintenance }}</div>
          <div class="bo-stat__label">维护中</div>
        </div>
        <div class="bo-stat">
          <div class="bo-stat__num">{{ (stats.utilizationRate * 100).toFixed(1) }}%</div>
          <div class="bo-stat__label">入住率</div>
        </div>
      </div>
    </section>

    <!-- 主体：医院分组 + 右侧栏 -->
    <div class="bo-body">
      <section class="bo-main">
        <div v-for="group in hospitals" :key="group.hospital" class="bo-hospital">
          <h2 class="bo-hospital__title">{{ group.hospital }}</h2>
          <div class="bo-hospital__depts">
            <BedDeptRow
              v-for="dept in group.depts"
              :key="`${group.hospital}-${dept.deptName}`"
              :row="dept"
              class="bo-dept-row"
              @bed-click="handleBedClick"
            />
          </div>
        </div>
      </section>

      <aside class="bo-side">
        <!-- 危重事件告警 -->
        <div class="bo-side-card">
          <header class="bo-side-card__header">
            <span class="bo-side-card__title">危重事件告警</span>
            <el-tag type="danger" size="small" effect="dark">
              {{ alerts.filter((a) => a.level === 'CRITICAL').length }}
            </el-tag>
          </header>
          <ul class="bo-alerts">
            <li
              v-for="alert in alerts"
              :key="alert.id"
              class="bo-alerts__item"
              @click="handleAlertClick(alert)"
            >
              <span class="bo-alerts__time">{{ alert.time }}</span>
              <div class="bo-alerts__content">
                <span class="bo-alerts__title">{{ alert.title }}</span>
                <span class="bo-alerts__loc">{{ alert.location }}</span>
              </div>
              <el-tag :type="severityBadgeColor(alert.level)" size="small" effect="plain">
                {{ severityLabel(alert.level) }}
              </el-tag>
            </li>
          </ul>
        </div>

        <!-- 床房体征 -->
        <div class="bo-side-card">
          <header class="bo-side-card__header">
            <span class="bo-side-card__title">床房体征</span>
            <span class="bo-side-card__meta">（最新床位快照）</span>
          </header>
          <div v-if="vitals" class="bo-vitals">
            <div class="bo-vitals__item">
              <span class="bo-vitals__label">HR</span>
              <span class="bo-vitals__value">{{ vitals.hr }} bpm</span>
            </div>
            <div class="bo-vitals__item">
              <span class="bo-vitals__label">SpO₂</span>
              <span class="bo-vitals__value">{{ vitals.spo2 }}%</span>
            </div>
            <div class="bo-vitals__item">
              <span class="bo-vitals__label">RR</span>
              <span class="bo-vitals__value">{{ vitals.rr }} /分</span>
            </div>
            <div class="bo-vitals__item">
              <span class="bo-vitals__label">NIBP</span>
              <span class="bo-vitals__value">{{ vitals.nibp }} mmHg</span>
            </div>
          </div>
        </div>

        <!-- 重症监控 -->
        <div class="bo-side-card">
          <header class="bo-side-card__header">
            <span class="bo-side-card__title">重症监控</span>
          </header>
          <div v-if="monitor" class="bo-monitor">
            <div class="bo-monitor__row">
              <span class="bo-monitor__label">床位总数</span>
              <span class="bo-monitor__val">{{ monitor.bedCount }}</span>
            </div>
            <div class="bo-monitor__row">
              <span class="bo-monitor__label">在管患者</span>
              <span class="bo-monitor__val bo-monitor__val--danger">
                {{ monitor.totalPatients }}
              </span>
            </div>
            <div class="bo-monitor__row">
              <span class="bo-monitor__label">已占用</span>
              <span class="bo-monitor__val">{{ monitor.occupied }}</span>
            </div>
            <div class="bo-monitor__row">
              <span class="bo-monitor__label">待清洁</span>
              <span class="bo-monitor__val bo-monitor__val--warning">
                {{ monitor.cleaning }}
              </span>
            </div>
            <el-button type="primary" size="default" class="bo-monitor__btn">
              进入指挥台
            </el-button>
          </div>
        </div>
      </aside>
    </div>
  </div>
</template>

<style scoped lang="scss">
.bed-overview {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
  padding-bottom: var(--spacing-xl);
}

.bo-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: var(--spacing-md);

  &__stats {
    display: flex;
    gap: var(--spacing-md);
  }
}

.bo-stat {
  min-width: 88px;
  padding: 10px 16px;
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);
  text-align: center;

  &__num {
    font-size: 22px;
    font-weight: 700;
    color: var(--el-color-primary);
    line-height: 1.1;

    &--danger {
      color: var(--el-color-danger);
    }
    &--success {
      color: var(--el-color-success);
    }
    &--warning {
      color: var(--el-color-warning);
    }
    &--gray {
      color: var(--el-text-color-secondary);
    }
  }

  &__label {
    margin-top: 4px;
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.bo-body {
  display: flex;
  gap: var(--spacing-lg);
  align-items: flex-start;
}

.bo-main {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.bo-hospital {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  padding: var(--spacing-lg);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__title {
    margin: 0;
    font-size: var(--font-size-base);
    font-weight: 700;
    color: var(--el-text-color-primary);
    padding-left: 10px;
    border-left: 3px solid var(--el-color-primary);
  }

  &__depts {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
  }
}

.bo-side {
  width: 300px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
}

.bo-side-card {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  padding: var(--spacing-md);
  border-radius: var(--border-radius-base);
  background: var(--el-bg-color);
  border: 1px solid var(--el-border-color-lighter);

  &__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--spacing-sm);
  }

  &__title {
    font-size: var(--font-size-base);
    font-weight: 600;
    color: var(--el-text-color-primary);
  }

  &__meta {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.bo-alerts {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;

  &__item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border-radius: 8px;
    cursor: pointer;
    background: var(--el-fill-color-lighter);
    transition: background 0.15s;

    &:hover {
      background: var(--el-fill-color);
    }
  }

  &__time {
    font-size: 12px;
    font-weight: 600;
    color: var(--el-color-primary);
    min-width: 38px;
  }

  &__content {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
  }

  &__title {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-primary);
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
  }

  &__loc {
    font-size: var(--font-size-xs);
    color: var(--el-text-color-secondary);
  }
}

.bo-vitals {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px 10px;
  padding: 4px 2px;

  &__item {
    display: flex;
    flex-direction: column;
    padding: 6px 10px;
    border-radius: 8px;
    background: var(--el-color-primary-light-9);
  }

  &__label {
    font-size: 11px;
    color: var(--el-text-color-secondary);
  }

  &__value {
    margin-top: 2px;
    font-size: var(--font-size-base);
    font-weight: 600;
    color: var(--el-color-primary);
  }
}

.bo-monitor {
  display: flex;
  flex-direction: column;
  gap: 6px;

  &__row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 6px 2px;
    border-bottom: 1px dashed var(--el-border-color-lighter);

    &:last-of-type {
      border-bottom: none;
    }
  }

  &__label {
    font-size: var(--font-size-sm);
    color: var(--el-text-color-secondary);
  }

  &__val {
    font-size: var(--font-size-sm);
    font-weight: 600;
    color: var(--el-text-color-primary);

    &--danger {
      color: var(--el-color-danger);
    }
    &--warning {
      color: var(--el-color-warning);
    }
  }

  &__btn {
    margin-top: 6px;
    width: 100%;
  }
}
</style>
