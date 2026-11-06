<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import AutoRollList from '@/features/gis-map/components/AutoRollList.vue'
import MonitorPanel from '@/features/gis-map/components/MonitorPanel.vue'

interface FeedItem {
  key: string | number
  time?: string
  text: string
  /** 完整日期（ISO 或 YYYY-MM-DD 前缀匹配），启用筛选时必传 */
  date?: string
}

/** 放大态详情：关键参数 / 工作原理 / 操作指引 / 注意事项 / 变更记录 */
export interface FeedDetailParam {
  name: string
  range: string
  desc: string
}

export interface FeedDetail {
  /** 运行状态概览（实时数据） */
  summary: Array<{ label: string; value: string | number }>
  /** 工作原理说明 */
  principle: string
  /** 关键参数：名称 / 取值范围 / 说明 */
  params: FeedDetailParam[]
  /** 操作指引（分步） */
  guide: string[]
  /** 注意事项 */
  notices: string[]
  /** 历史变更记录 */
  changes: Array<{ time: string; text: string }>
}

const props = withDefaults(
  defineProps<{
    title: string
    items: FeedItem[]
    emptyText: string
    /** 启用顶部 年/月/日 筛选（默认关闭；默认选中当天） */
    enableFilter?: boolean
    /** 放大态详情内容（传入后才在放大视图中展示） */
    detail?: FeedDetail | null
  }>(),
  { enableFilter: false, detail: null },
)

const now = new Date()

const yearOptions = computed(() => [now.getFullYear() - 1, now.getFullYear(), now.getFullYear() + 1])
const monthOptions = Array.from({ length: 12 }, (_, index) => index + 1)

const selYear = ref(now.getFullYear())
const selMonth = ref(now.getMonth() + 1)
const selDay = ref(now.getDate())

const dayOptions = computed(() => {
  const days = new Date(selYear.value, selMonth.value, 0).getDate()
  return Array.from({ length: days }, (_, index) => index + 1)
})

// 切换年/月后，日期超出当月天数时收敛到最后一天
watch([selYear, selMonth], () => {
  if (selDay.value > dayOptions.value.length) {
    selDay.value = dayOptions.value.length
  }
})

function pad(value: number) {
  return String(value).padStart(2, '0')
}

const dateSignature = computed(
  () => `${selYear.value}-${pad(selMonth.value)}-${pad(selDay.value)}`,
)

const filteredItems = computed(() => {
  if (!props.enableFilter) {
    return props.items
  }
  return props.items.filter((item) => item.date?.slice(0, 10) === dateSignature.value)
})

const emptyTip = computed(() =>
  props.enableFilter && props.items.length > 0 ? '该日期暂无调度事件' : props.emptyText,
)
</script>

<template>
  <!-- feed-panel 标记：供大屏对「调度事件板块」做悬停聚焦（放大 + 移向视图中心） -->
  <MonitorPanel :title="title" :scroll="false" class="feed-panel">
    <template #action>
      <div v-if="enableFilter" class="feed-filter" role="group" aria-label="按日期筛选调度事件">
        <select v-model.number="selYear" class="feed-filter__select" aria-label="选择年份">
          <option v-for="year in yearOptions" :key="year" :value="year">{{ year }}年</option>
        </select>
        <select v-model.number="selMonth" class="feed-filter__select" aria-label="选择月份">
          <option v-for="month in monthOptions" :key="month" :value="month">{{ month }}月</option>
        </select>
        <select v-model.number="selDay" class="feed-filter__select" aria-label="选择日期">
          <option v-for="day in dayOptions" :key="day" :value="day">{{ day }}日</option>
        </select>
      </div>
    </template>
    <AutoRollList
      v-if="filteredItems.length"
      class="event-feed__body"
      item-selector=".event-feed__item"
      :gap="8"
    >
      <!-- key 绑定筛选条件：条件变更时重建列表，触发平滑过渡动画 -->
      <div :key="dateSignature" class="event-feed">
        <div v-for="item in filteredItems" :key="item.key" class="event-feed__item">
          <time v-if="item.time" class="event-feed__time">{{ item.time }}</time>
          <span class="event-feed__text">{{ item.text }}</span>
        </div>
      </div>
    </AutoRollList>
    <p v-else class="event-feed__empty">{{ emptyTip }}</p>
    <!-- 放大态详情视图：仅在 is-board-focus 时展示，滚动列表同步隐藏 -->
    <div v-if="detail" class="event-detail">
      <div class="event-detail__status" role="group" aria-label="运行状态">
        <div v-for="row in detail.summary" :key="row.label" class="event-detail__cell">
          <span class="event-detail__cell-label">{{ row.label }}</span>
          <strong class="event-detail__cell-value">{{ row.value }}</strong>
        </div>
      </div>
      <section class="event-detail__section">
        <h4 class="event-detail__heading">工作原理</h4>
        <p class="event-detail__text">{{ detail.principle }}</p>
      </section>
      <section class="event-detail__section">
        <h4 class="event-detail__heading">关键参数</h4>
        <div
          v-for="param in detail.params"
          :key="param.name"
          class="event-detail__param"
        >
          <span class="event-detail__param-name">{{ param.name }}</span>
          <code class="event-detail__param-range">{{ param.range }}</code>
          <span class="event-detail__param-desc">{{ param.desc }}</span>
        </div>
      </section>
      <section class="event-detail__section">
        <h4 class="event-detail__heading">操作指引</h4>
        <ol class="event-detail__list">
          <li v-for="(step, index) in detail.guide" :key="index">{{ step }}</li>
        </ol>
      </section>
      <section class="event-detail__section">
        <h4 class="event-detail__heading">注意事项</h4>
        <ul class="event-detail__list">
          <li v-for="(item, index) in detail.notices" :key="index">{{ item }}</li>
        </ul>
      </section>
      <section class="event-detail__section">
        <h4 class="event-detail__heading">变更记录</h4>
        <ul class="event-detail__list event-detail__changes">
          <li v-for="change in detail.changes" :key="change.time + change.text">
            <em>{{ change.time }}</em>{{ change.text }}
          </li>
        </ul>
      </section>
    </div>
    <!-- 右上角缩放按钮：点击放大并固定页面中心，再次点击还原（事件委托由大屏处理） -->
    <button
      type="button"
      class="board-zoom"
      data-board-action="zoom"
      aria-label="放大/还原板块"
    >
      <span class="zoom-in-label" aria-hidden="true">⤢</span>
      <span class="zoom-out-label" aria-hidden="true">✕</span>
    </button>
    <!-- 聚焦工具条：仅在板块聚焦（is-board-focus）时浮现 -->
    <div class="board-toolbar" role="toolbar" aria-label="板块操作">
      <button type="button" class="board-toolbar__btn" data-board-action="detail">查看详情</button>
      <button type="button" class="board-toolbar__btn" data-board-action="close">关闭</button>
    </div>
  </MonitorPanel>
</template>

<style scoped lang="scss">
.event-feed {
  display: flex;
  flex-direction: column;
  gap: 8px;
  animation: feed-swap 0.28s ease both;
}

.event-feed__item {
  display: flex;
  gap: 8px;
  padding: 6px 8px;
  font-size: 0.92em;
  background: var(--gis-bg-mid);
  border-left: 2px solid var(--gis-line);
  border-radius: 4px;
  /* 悬停聚焦：放大 + 阴影，≤300ms 过渡 */
  transition:
    transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
    box-shadow 0.28s cubic-bezier(0.22, 1, 0.36, 1),
    background-color 0.28s ease,
    border-color 0.28s ease;

  &:hover {
    border-left-color: var(--gis-cyan);
  }

  &.is-focus {
    position: relative;
    z-index: 5;
    transform: scale(1.04);
    background: var(--gis-panel);
    border-left-color: var(--gis-cyan);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
  }
}

.event-feed__time {
  flex: none;
  color: var(--gis-muted);
  font-variant-numeric: tabular-nums;
}

.event-feed__text {
  min-width: 0;
  color: var(--gis-text);
}

.event-feed__empty {
  margin: 0;
  padding: 16px 0;
  font-size: 0.92em;
  text-align: center;
  color: var(--gis-muted);
}

/* 顶部 年/月/日 筛选控件 */
.feed-filter {
  display: inline-flex;
  /* 避让右上角常驻的缩放按钮（24px + 边距） */
  margin-right: 32px;
  gap: 4px;
}

.feed-filter__select {
  padding: 2px 2px;
  font-size: 0.85em;
  color: var(--gis-text);
  background: var(--gis-bg-mid);
  border: 1px solid var(--gis-line);
  border-radius: 6px;
  outline: none;
  cursor: pointer;
  transition: border-color 0.2s ease;

  &:hover {
    border-color: var(--gis-cyan);
  }

  &:focus-visible {
    border-color: var(--gis-cyan);
    box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.18);
  }
}

@keyframes feed-swap {
  from {
    opacity: 0;
    transform: translateY(6px);
  }

  to {
    opacity: 1;
    transform: none;
  }
}

/* 放大态详情视图：常态隐藏，聚焦时替换滚动列表 */
.event-detail {
  display: none;
  min-height: 0;
  flex: 1;
  flex-direction: column;
  gap: 8px;
  overflow-y: auto;
  scrollbar-width: none;
}

.event-detail::-webkit-scrollbar {
  display: none;
}

.feed-panel.is-board-focus .event-detail {
  display: flex;
}

.feed-panel.is-board-focus .event-feed__body,
.feed-panel.is-board-focus .event-feed__empty {
  display: none;
}

.event-detail__status {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 6px;
}

.event-detail__cell {
  padding: 6px 8px;
  background: color-mix(in srgb, var(--gis-cyan) 8%, transparent);
  border: 1px solid color-mix(in srgb, var(--gis-cyan) 25%, transparent);
  border-radius: 8px;
}

.event-detail__cell-label {
  display: block;
  font-size: 0.85em;
  color: var(--gis-muted);
}

.event-detail__cell-value {
  font-size: 1.05em;
  color: var(--gis-bright);
}

.event-detail__section {
  padding: 8px 10px;
  border: 1px solid var(--gis-line);
  border-radius: 8px;
}

.event-detail__heading {
  margin-bottom: 6px;
  font-size: 0.95em;
  color: var(--gis-cyan);
}

.event-detail__text {
  font-size: 0.9em;
  line-height: 1.7;
  color: var(--gis-text);
}

.event-detail__param {
  display: grid;
  grid-template-columns: auto auto 1fr;
  gap: 6px 10px;
  align-items: baseline;
  padding: 4px 0;
  font-size: 0.9em;
}

.event-detail__param + .event-detail__param {
  border-top: 1px dashed var(--gis-line);
}

.event-detail__param-name {
  color: var(--gis-bright);
  white-space: nowrap;
}

.event-detail__param-range {
  padding: 1px 6px;
  font-size: 0.9em;
  color: var(--gis-cyan);
  white-space: nowrap;
  background: color-mix(in srgb, var(--gis-cyan) 10%, transparent);
  border-radius: 4px;
}

.event-detail__param-desc {
  color: var(--gis-muted);
}

.event-detail__list {
  padding-left: 1.2em;
  font-size: 0.9em;
  line-height: 1.8;
  color: var(--gis-text);
}

.event-detail__changes em {
  margin-right: 6px;
  font-size: 0.9em;
  font-style: normal;
  color: var(--gis-cyan);
}

/* 右上角缩放按钮：常驻显示，聚焦时切换为 ✕（还原） */
.board-zoom {
  position: absolute;
  top: 8px;
  right: 8px;
  z-index: 12;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  font-size: 13px;
  line-height: 1;
  color: var(--gis-muted);
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 50%;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12);
  cursor: pointer;
  transition:
    border-color 0.2s ease,
    color 0.2s ease,
    background-color 0.2s ease,
    transform 0.2s ease;

  &:hover {
    color: var(--gis-cyan);
    border-color: var(--gis-cyan);
    transform: scale(1.08);
  }
}

.zoom-out-label {
  display: none;
}

.feed-panel.is-board-focus .board-zoom {
  color: #fff;
  background: var(--gis-cyan);
  border-color: var(--gis-cyan);
}

.feed-panel.is-board-focus .zoom-in-label {
  display: none;
}

.feed-panel.is-board-focus .zoom-out-label {
  display: inline;
}

/* 聚焦工具条：默认隐藏，板块聚焦时浮现于标题区下方 */
.board-toolbar {
  position: absolute;
  top: 44px;
  right: 10px;
  z-index: 10;
  display: inline-flex;
  gap: 6px;
  opacity: 0;
  pointer-events: none;
  transform: translateY(-4px);
  transition:
    opacity 0.28s ease,
    transform 0.28s ease;
}

/* .feed-panel 为本组件根节点（继承 scoped 属性），普通作用域选择器即可命中 */
.feed-panel.is-board-focus .board-toolbar {
  opacity: 1;
  pointer-events: auto;
  transform: none;
}

.board-toolbar__btn {
  padding: 3px 10px;
  font-size: 0.85em;
  color: var(--gis-text);
  white-space: nowrap;
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 999px;
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
  cursor: pointer;
  transition:
    border-color 0.2s ease,
    color 0.2s ease,
    background-color 0.2s ease;

  &:hover {
    border-color: var(--gis-cyan);
    color: var(--gis-cyan);
  }
}

@media (prefers-reduced-motion: reduce) {
  .event-feed {
    animation: none;
  }

  .event-feed__item {
    transition: none;
  }
}
</style>
