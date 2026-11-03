<script setup lang="ts">
import type { Component } from 'vue'
import type { HandoverTodoType } from '@/features/handover-center/types/handover-sheet'
import type { HandoverTodo } from '@/shared/api/handover-api'
import {
  ChatLineSquare,
  EditPen,
  RefreshLeft,
  Switch,
  Timer,
  UserFilled,
} from '@element-plus/icons-vue'

type TodoTone = 'primary' | 'success' | 'info' | 'warning' | 'danger'

interface TodoMeta {
  icon: Component
  tone: TodoTone
  action: string
}

const props = defineProps<{
  todos: HandoverTodo[]
  loading: boolean
}>()

const emit = defineEmits<{
  open: [todo: HandoverTodo]
}>()

const TODO_META: Record<HandoverTodoType, TodoMeta> = {
  CONFIRM_DRAFT: { icon: EditPen, tone: 'warning', action: '去确认' },
  SPECIAL_NARRATIVE: { icon: ChatLineSquare, tone: 'primary', action: '去补叙述' },
  REJECTED: { icon: RefreshLeft, tone: 'danger', action: '去修改' },
  NURSE_UNCONFIRMED: { icon: UserFilled, tone: 'warning', action: '去确认护理' },
  TAKE_OVER: { icon: Switch, tone: 'info', action: '去接管' },
  OVERSTAY: { icon: Timer, tone: 'warning', action: '去处理' },
}

function metaOf(todo: HandoverTodo): TodoMeta {
  return TODO_META[todo.type]
}

function handleOpen(todo: HandoverTodo) {
  emit('open', todo)
}
</script>

<template>
  <section class="todo-card">
    <header class="todo-card__head">
      <span class="todo-card__title">待办事项</span>
      <span class="todo-card__count">{{ props.todos.length }} 项</span>
    </header>
    <div v-loading="props.loading" class="todo-card__body">
      <button
        v-for="todo in props.todos"
        :key="todo.id"
        type="button"
        class="todo-item"
        @click="handleOpen(todo)"
      >
        <span class="todo-item__icon" :class="`todo-item__icon--${metaOf(todo).tone}`">
          <el-icon><component :is="metaOf(todo).icon" /></el-icon>
        </span>
        <span class="todo-item__main">
          <span class="todo-item__title">
            {{ todo.title }}
            <span class="todo-item__count">{{ todo.count }}</span>
          </span>
          <span class="todo-item__desc">{{ todo.description }}</span>
        </span>
        <span class="todo-item__action">{{ metaOf(todo).action }}</span>
      </button>
      <el-empty
        v-if="!props.loading && !props.todos.length"
        description="本班暂无待办"
        :image-size="72"
      />
    </div>
  </section>
</template>

<style scoped lang="scss">
.todo-card {
  display: flex;
  flex-direction: column;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.todo-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px var(--spacing-lg);
  border-bottom: 1px solid var(--color-border-light);
}

.todo-card__title {
  font-size: var(--font-size-base);
  font-weight: 600;
  color: var(--color-text);
}

.todo-card__count {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.todo-card__body {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-sm);
  min-height: 120px;
  padding: var(--spacing-md);
}

.todo-item {
  display: flex;
  align-items: center;
  gap: var(--spacing-md);
  width: 100%;
  padding: 10px 12px;
  text-align: left;
  cursor: pointer;
  background: var(--color-bg-muted);
  border: 1px solid transparent;
  border-radius: var(--border-radius-base);
  transition: border-color 0.15s;

  &:hover {
    border-color: var(--color-primary-light);
  }
}

.todo-item__icon {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 30px;
  height: 30px;
  font-size: 16px;
  border-radius: var(--border-radius-sm);
}

.todo-item__icon--primary {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.todo-item__icon--success {
  color: var(--color-success);
  background: var(--color-success-bg);
}

.todo-item__icon--info {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.todo-item__icon--warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.todo-item__icon--danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.todo-item__main {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.todo-item__title {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text);
}

.todo-item__count {
  min-width: 18px;
  padding: 0 5px;
  font-size: var(--font-size-xs);
  font-weight: 600;
  line-height: 16px;
  color: var(--color-on-primary);
  text-align: center;
  background: var(--color-warning);
  border-radius: 9px;
}

.todo-item__desc {
  overflow: hidden;
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.todo-item__action {
  flex: none;
  font-size: var(--font-size-xs);
  color: var(--color-primary);
}
</style>
