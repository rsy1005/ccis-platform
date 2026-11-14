<script setup lang="ts">
import type { Component } from 'vue'
import type {
  MessageCategory,
  MessageFilter,
  MessageLevel,
  MessageRow,
} from '@/features/hospital-warning/message-center/types/message-center'
import {
  ArrowRight,
  ChatDotRound,
  Refresh,
  Setting,
  Tickets,
  WarningFilled,
} from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  MESSAGE_CATEGORY_LABELS,
  MESSAGE_FILTER_LABELS,
  MESSAGE_LEVEL_LABELS,
} from '@/features/hospital-warning/message-center/constants/message-center-theme'
import { useMessageCenterStore } from '@/stores/message-center-store'
import { formatDate } from '@/utils/format-date'

const FILTERS: MessageFilter[] = ['all', 'warning', 'consultation', 'system', 'task']

/** 页面级刷新间隔：与顶栏未读数同频，邀请发出后 3 秒内出现在列表里 */
const PAGE_REFRESH_MS = 3_000

const CATEGORY_ICONS: Record<MessageCategory, Component> = {
  warning: WarningFilled,
  consultation: ChatDotRound,
  system: Setting,
  task: Tickets,
}

const CATEGORY_TONES: Record<MessageCategory, string> = {
  warning: 'is-alert',
  consultation: 'is-consult',
  system: 'is-system',
  task: 'is-task',
}

const LEVEL_TONES: Record<Exclude<MessageLevel, ''>, string> = {
  level1: 'level--danger',
  level2: 'level--warning',
  level3: 'level--info',
}

const route = useRoute()
const router = useRouter()
const messageStore = useMessageCenterStore()
const activeFilter = ref<MessageFilter>('all')
/** 只看未读：便于在已读/未读混杂时快速定位待处理消息 */
const onlyUnread = ref(false)
let refreshTimer: ReturnType<typeof setInterval> | undefined

const totalCount = computed(() => messageStore.messages.length)

/** 未读数以 GET /messages/unread-count 返回值为准 */
const unreadTotal = computed(() => messageStore.unreadCount)

const readCount = computed(() => totalCount.value - unreadTotal.value)

const filterOptions = computed(() =>
  FILTERS.map((value) => {
    const rows =
      value === 'all'
        ? messageStore.messages
        : messageStore.messages.filter((item) => item.category === value)
    return {
      value,
      label: MESSAGE_FILTER_LABELS[value],
      count: rows.length,
      unread: rows.filter((item) => item.readAt === null).length,
    }
  }),
)

const visibleMessages = computed(() => {
  const rows =
    activeFilter.value === 'all'
      ? messageStore.messages
      : messageStore.messages.filter((item) => item.category === activeFilter.value)
  return onlyUnread.value ? rows.filter((item) => item.readAt === null) : rows
})

const refreshedText = computed(() =>
  messageStore.refreshedAt ? formatDate(messageStore.refreshedAt, 'HH:mm:ss') : '—',
)

function isFilterValue(value: unknown): value is MessageFilter {
  return typeof value === 'string' && FILTERS.includes(value as MessageFilter)
}

function applyCategoryQuery() {
  const raw = route.query.category
  const category = Array.isArray(raw) ? raw[0] : raw
  activeFilter.value = isFilterValue(category) ? category : 'all'
}

function levelTone(level: MessageLevel) {
  return level ? LEVEL_TONES[level] : ''
}

/** 用服务端 createdAt 自行格式化，不再依赖相对时间字段 */
function formatMessageTime(value: string) {
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) {
    return ''
  }
  const now = new Date()
  const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime()
  const time = date.getTime()
  if (time >= todayStart) {
    return formatDate(date, 'HH:mm')
  }
  if (time >= todayStart - 86_400_000) {
    return `昨天 ${formatDate(date, 'HH:mm')}`
  }
  return formatDate(date, 'MM-DD HH:mm')
}

function openMessage(row: MessageRow) {
  if (row.readAt === null) {
    void messageStore.markRead(row.id)
  }
  void router.push(row.target)
}

async function markAllRead() {
  if (unreadTotal.value === 0) {
    return
  }
  await messageStore.markAllRead()
  ElMessage.success('已将全部消息标记为已读')
}

watch(
  () => route.query.category,
  () => applyCategoryQuery(),
)

onMounted(() => {
  applyCategoryQuery()
  void messageStore.loadMessages()
  // 消息中心页自己轮询列表：顶栏只轮询未读数，页面停留时要能自动出现新消息
  refreshTimer = setInterval(() => {
    void messageStore.loadMessages(true).catch(() => {
      // 轮询失败静默处理，下一轮重试
    })
  }, PAGE_REFRESH_MS)
})

onUnmounted(() => {
  if (refreshTimer !== undefined) {
    clearInterval(refreshTimer)
    refreshTimer = undefined
  }
})
</script>

<template>
  <section class="feature-page message-page">
    <header class="message-head">
      <div class="message-head__intro">
        <h1 class="message-head__title">消息中心</h1>
        <p class="message-head__meta">
          共 {{ totalCount }} 条消息，未读
          <strong class="message-head__num">{{ unreadTotal }}</strong> 条 · 已读
          <strong class="message-head__num">{{ readCount }}</strong> 条 · 高等级消息优先展示
        </p>
      </div>
      <div class="message-head__actions">
        <span class="message-live">
          <el-icon class="message-live__icon"><Refresh /></el-icon>
          实时刷新 · {{ refreshedText }}
        </span>
        <button
          type="button"
          class="status-toggle"
          :class="{ 'is-active': onlyUnread }"
          :aria-pressed="onlyUnread"
          @click="onlyUnread = !onlyUnread"
        >
          只看未读
        </button>
        <el-button :disabled="unreadTotal === 0" @click="markAllRead"> 全部已读 </el-button>
      </div>
    </header>

    <div class="message-filters">
      <button
        v-for="option in filterOptions"
        :key="option.value"
        type="button"
        class="filter-chip"
        :class="{ 'is-active': activeFilter === option.value }"
        @click="activeFilter = option.value"
      >
        <span class="filter-chip__label">{{ option.label }}</span>
        <span class="filter-chip__count">{{ option.count }}</span>
        <span v-if="option.unread > 0" class="filter-chip__badge">{{ option.unread }}</span>
      </button>
    </div>

    <div v-loading="messageStore.loading" class="message-list">
      <button
        v-for="row in visibleMessages"
        :key="row.id"
        type="button"
        class="message-card"
        :class="{ 'is-unread': row.readAt === null }"
        @click="openMessage(row)"
      >
        <span class="message-card__icon" :class="CATEGORY_TONES[row.category]">
          <el-icon :size="18"><component :is="CATEGORY_ICONS[row.category]" /></el-icon>
        </span>
        <span class="message-card__body">
          <span class="message-card__line">
            <span class="message-tag message-tag--category">
              {{ MESSAGE_CATEGORY_LABELS[row.category] }}
            </span>
            <span v-if="row.level" class="message-tag" :class="levelTone(row.level)">
              {{ MESSAGE_LEVEL_LABELS[row.level] }}
            </span>
            <span
              class="message-tag message-tag--status"
              :class="row.readAt === null ? 'is-unread' : 'is-read'"
            >
              {{ row.readAt === null ? '未读' : '已读' }}
            </span>
            <span class="message-card__title">{{ row.title }}</span>
          </span>
          <span class="message-card__desc">{{ row.description }}</span>
        </span>
        <span class="message-card__side">
          <span class="message-card__time">{{ formatMessageTime(row.createdAt) }}</span>
          <el-icon class="message-card__arrow"><ArrowRight /></el-icon>
        </span>
      </button>

      <p v-if="!messageStore.loading && visibleMessages.length === 0" class="message-empty">
        {{ onlyUnread ? '暂无未读消息' : '暂无该分类消息' }}
      </p>
    </div>

    <footer class="message-foot">
      <span class="message-foot__hint">
        <span class="message-foot__dot" />
        消息触达预警、会诊、任务与系统运行状态，点击任一条消息可进入对应业务页面
      </span>
    </footer>
  </section>
</template>

<style scoped lang="scss">
.message-page {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-lg);
}

.message-head {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-md);
  align-items: flex-start;
  justify-content: space-between;
}

.message-head__title {
  margin: 0;
  color: var(--color-text);
  font-size: 22px;
  font-weight: 700;
  line-height: 1.3;
}

.message-head__meta {
  margin: 6px 0 0;
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
}

.message-head__num {
  color: var(--color-text);
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.message-head__actions {
  display: flex;
  gap: var(--spacing-md);
  align-items: center;
}

.message-live {
  display: inline-flex;
  gap: 6px;
  align-items: center;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
  font-variant-numeric: tabular-nums;
}

.message-live__icon {
  color: var(--color-success);
}

.status-toggle {
  height: 32px;
  padding: 0 14px;
  color: var(--color-text-secondary);
  font: inherit;
  font-size: var(--font-size-xs);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: 999px;
  cursor: pointer;
  transition:
    color 0.18s ease,
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.status-toggle:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.status-toggle.is-active {
  color: var(--color-primary);
  font-weight: 600;
  background: var(--color-primary-soft);
  border-color: var(--color-primary-light);
}

.message-filters {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
}

.filter-chip {
  position: relative;
  display: inline-flex;
  gap: 6px;
  align-items: center;
  height: 32px;
  padding: 0 12px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-base);
  cursor: pointer;
  transition:
    color 0.18s ease,
    background-color 0.18s ease,
    border-color 0.18s ease;
}

.filter-chip:hover {
  color: var(--color-primary);
  border-color: var(--color-primary-light);
}

.filter-chip.is-active {
  color: var(--color-primary);
  font-weight: 600;
  background: var(--color-primary-soft);
  border-color: var(--color-primary-light);
}

.filter-chip__count {
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  font-variant-numeric: tabular-nums;
}

.filter-chip.is-active .filter-chip__count {
  color: var(--color-primary);
}

.filter-chip__badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 16px;
  height: 16px;
  padding: 0 4px;
  color: var(--color-text-inverse);
  font-size: 10px;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
  line-height: 1;
  background: var(--color-danger);
  border-radius: 999px;
}

.message-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-height: 120px;
}

.message-card {
  display: flex;
  gap: 14px;
  align-items: flex-start;
  width: 100%;
  padding: 14px 16px;
  text-align: left;
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
  cursor: pointer;
  transition:
    border-color 0.18s ease,
    box-shadow 0.18s ease,
    transform 0.18s ease;
}

.message-card:hover {
  border-color: var(--color-primary-light);
  box-shadow: var(--shadow-base);
  transform: translateY(-1px);
}

.message-card.is-unread {
  background: var(--color-primary-subtle);
  border-left: 3px solid var(--color-primary);
}

.message-card__icon {
  display: inline-flex;
  flex: none;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: var(--border-radius-base);
}

.message-card__icon.is-alert {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.message-card__icon.is-consult {
  color: var(--color-primary);
  background: var(--color-primary-soft);
}

.message-card__icon.is-system {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.message-card__icon.is-task {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.message-card__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.message-card__line {
  display: flex;
  flex-wrap: wrap;
  gap: var(--spacing-sm);
  align-items: center;
}

.message-card__title {
  color: var(--color-text);
  font-size: var(--font-size-base);
  font-weight: 600;
  line-height: 1.4;
}

.message-card__desc {
  color: var(--color-text-secondary);
  font-size: var(--font-size-sm);
  line-height: 1.6;
}

.message-card__side {
  display: flex;
  flex: none;
  gap: var(--spacing-sm);
  align-items: center;
  align-self: center;
  padding-left: var(--spacing-sm);
}

.message-card__time {
  color: var(--color-text-placeholder);
  font-size: var(--font-size-xs);
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.message-card__arrow {
  color: var(--color-text-placeholder);
  transition: color 0.18s ease;
}

.message-card:hover .message-card__arrow {
  color: var(--color-primary);
}

.message-tag {
  flex: none;
  padding: 1px 7px;
  font-size: 11px;
  line-height: 1.6;
  border-radius: var(--border-radius-sm);
}

.message-tag--category {
  color: var(--color-text-secondary);
  background: var(--color-bg-muted);
}

.message-tag--status {
  font-weight: 600;
}

.message-tag--status.is-unread {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.message-tag--status.is-read {
  color: var(--color-text-placeholder);
  background: var(--color-bg-muted);
}

.level--danger {
  color: var(--color-danger);
  background: var(--color-danger-bg);
}

.level--warning {
  color: var(--color-warning);
  background: var(--color-warning-bg);
}

.level--info {
  color: var(--color-info);
  background: var(--color-info-bg);
}

.message-empty {
  padding: 40px 0;
  margin: 0;
  color: var(--color-text-placeholder);
  font-size: var(--font-size-sm);
  text-align: center;
}

.message-foot {
  padding: 12px 16px;
  background: var(--color-bg-container);
  border: 1px dashed var(--color-border);
  border-radius: var(--border-radius-lg);
}

.message-foot__hint {
  display: inline-flex;
  gap: var(--spacing-sm);
  align-items: center;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.message-foot__dot {
  width: 6px;
  height: 6px;
  background: var(--color-primary);
  border-radius: 50%;
}

@media (width <= 640px) {
  .message-head__actions {
    width: 100%;
    justify-content: space-between;
  }

  .message-card {
    gap: 10px;
    padding: 12px;
  }

  .message-card__side {
    flex-direction: column;
    align-items: flex-end;
  }
}
</style>
