<script setup lang="ts">
import type { MonitorSummary } from '@/features/hospital-warning/department-monitor/types/department-monitor'
import { Bell, OfficeBuilding, UserFilled, VideoCamera } from '@element-plus/icons-vue'

defineProps<{
  summary: MonitorSummary
}>()

const emit = defineEmits<{
  /** 点击未结预警卡片，进入消息中心 */
  noticesClick: []
}>()
</script>

<template>
  <section class="kpi-grid">
    <article class="kpi">
      <span class="kpi__icon kpi__icon--primary">
        <el-icon :size="20"><OfficeBuilding /></el-icon>
      </span>
      <span class="kpi__body">
        <span class="kpi__label">覆盖科室</span>
        <strong class="kpi__value">{{ summary.coveredDepartments }}</strong>
        <span class="kpi__hint">院区与基层单元统一监控</span>
      </span>
    </article>

    <article class="kpi">
      <span class="kpi__icon kpi__icon--info">
        <el-icon :size="20"><UserFilled /></el-icon>
      </span>
      <span class="kpi__body">
        <span class="kpi__label">在床患者</span>
        <strong class="kpi__value">{{ summary.inpatients }}</strong>
        <span class="kpi__hint">纳入预警监控的在床患者</span>
      </span>
    </article>

    <article class="kpi">
      <span class="kpi__icon kpi__icon--success">
        <el-icon :size="20"><VideoCamera /></el-icon>
      </span>
      <span class="kpi__body">
        <span class="kpi__label">监控机位</span>
        <strong class="kpi__value">{{ summary.monitorCells }}</strong>
        <span class="kpi__hint">已接入的院内监控画面</span>
      </span>
    </article>

    <button type="button" class="kpi kpi--action" @click="emit('noticesClick')">
      <span class="kpi__icon kpi__icon--danger">
        <el-icon :size="20"><Bell /></el-icon>
      </span>
      <span class="kpi__body">
        <span class="kpi__label">未结预警</span>
        <strong class="kpi__value kpi__value--danger">{{ summary.pendingAlerts }}</strong>
        <span class="kpi__hint kpi__hint--link">点击查看预警消息 →</span>
      </span>
    </button>
  </section>
</template>

<style scoped lang="scss">
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: var(--spacing-lg);
  margin-top: var(--spacing-lg);
}

.kpi {
  display: flex;
  gap: var(--spacing-md);
  align-items: center;
  padding: 16px 18px;
  font: inherit;
  text-align: left;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  box-shadow: var(--shadow-sm);
}

.kpi--action {
  cursor: pointer;
  transition:
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.kpi--action:hover {
  border-color: var(--color-primary-light);
  box-shadow: var(--shadow-base);
}

.kpi__icon {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 42px;
  height: 42px;
  border-radius: var(--border-radius-base);
}

.kpi__icon--primary {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.kpi__icon--info {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.kpi__icon--danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.kpi__icon--success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.kpi__body {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.kpi__label {
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
}

.kpi__value {
  color: var(--color-text);
  font-size: 26px;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  line-height: 1.15;
}

.kpi__value--danger {
  color: var(--color-danger);
}

.kpi__hint {
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
}

.kpi__hint--link {
  color: var(--color-primary);
}

@media (width <= 900px) {
  .kpi-grid {
    grid-template-columns: 1fr;
  }
}
</style>
