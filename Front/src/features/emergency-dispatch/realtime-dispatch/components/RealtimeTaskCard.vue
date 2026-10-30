<script setup lang="ts">
import type {
  DispatchTask,
  StatusTone,
} from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { computed } from 'vue'

const props = defineProps<{
  task: DispatchTask
  statusLabel: string
  statusTone: StatusTone
  active: boolean
}>()

const emit = defineEmits<{
  select: []
  consult: []
  viewCabin: []
  detail: []
}>()

const crewText = computed(() => props.task.crewNames.join(' / ') || '—')
</script>

<template>
  <article
    class="task-card"
    :class="{ 'is-active': active }"
    role="button"
    tabindex="0"
    @click="emit('select')"
    @keydown.enter="emit('select')"
    @keydown.space.prevent="emit('select')"
  >
    <div class="task-card__head">
      <span class="task-card__plate">{{ task.plateNo }}</span>
      <button type="button" class="task-card__cabin" @click.stop="emit('viewCabin')">
        查看车内画面
      </button>
    </div>

    <div class="task-card__section">
      <span class="task-card__section-label">
        任务信息
        <span class="task-card__source" :class="`task-card__source--${task.source}`">
          {{ task.source === 'external' ? '120 自动' : '手动补录' }}
        </span>
      </span>
      <div class="task-card__actions">
        <el-button size="small" @click.stop="emit('detail')"> 详情 </el-button>
        <el-button size="small" @click.stop="emit('consult')"> 发起会诊 </el-button>
      </div>
    </div>

    <dl class="task-card__info">
      <div class="task-card__row">
        <dt>120 任务号</dt>
        <dd>{{ task.taskNo }}</dd>
      </div>
      <div class="task-card__row">
        <dt>所属医院</dt>
        <dd>{{ task.hospitalName }}</dd>
      </div>
      <div class="task-card__row">
        <dt>随车人员</dt>
        <dd>{{ crewText }}</dd>
      </div>
    </dl>

    <footer class="task-card__foot">
      <span class="status-pill" :class="`status-pill--${statusTone}`">{{ statusLabel }}</span>
      <span class="task-card__hospital">{{ task.hospitalName }}</span>
    </footer>
  </article>
</template>

<style scoped lang="scss">
.task-card {
  flex: none;
  padding: 14px 16px;
  cursor: pointer;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  transition:
    border-color 0.18s ease,
    box-shadow 0.18s ease;
}

.task-card:hover {
  border-color: var(--color-primary-light);
}

.task-card.is-active {
  border-color: var(--color-secondary);
  box-shadow: var(--shadow-sm);
}

.task-card:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 2px;
}

.task-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-sm);
}

.task-card__plate {
  font-size: 16px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--color-secondary);
}

.task-card__cabin {
  padding: 3px 9px;
  font-size: var(--font-size-xs);
  line-height: 1.5;
  color: var(--color-secondary);
  white-space: nowrap;
  cursor: pointer;
  background: var(--color-primary-soft);
  border: 0;
  border-radius: var(--border-radius-sm);
  transition: background-color 0.18s ease;
}

.task-card__cabin:hover {
  background: var(--color-primary-light);
}

.task-card__section {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-sm);
  margin-top: 14px;
}

.task-card__actions {
  display: flex;
  flex: none;
  gap: 6px;
  align-items: center;
}

.task-card__section-label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-sm);
  font-weight: 500;
  color: var(--color-text-secondary);
}

.task-card__source {
  padding: 1px 6px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  border-radius: var(--border-radius-sm);
}

.task-card__source--external {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.task-card__source--manual {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.task-card__info {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin: 10px 0 0;
}

.task-card__row {
  display: grid;
  grid-template-columns: 72px minmax(0, 1fr);
  gap: var(--spacing-sm);
  font-size: var(--font-size-sm);
  line-height: 1.5;
}

.task-card__row dt {
  color: var(--color-text-secondary);
}

.task-card__row dd {
  margin: 0;
  color: var(--color-text);
  word-break: break-all;
}

.task-card__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-sm);
  margin-top: 14px;
}

.task-card__hospital {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
  text-align: right;
}

.status-pill {
  display: inline-flex;
  flex: none;
  align-items: center;
  padding: 3px 10px;
  font-size: var(--font-size-xs);
  font-weight: 500;
  line-height: 1.5;
  white-space: nowrap;
  border-radius: var(--border-radius-sm);
}

.status-pill--orange {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.status-pill--red {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.status-pill--blue {
  color: var(--color-secondary);
  background: var(--color-primary-soft);
}

.status-pill--gray {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.status-pill--green {
  color: var(--color-success);
  background: var(--color-success-bg);
}
</style>
