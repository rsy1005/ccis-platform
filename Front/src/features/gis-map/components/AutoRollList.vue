<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'

/**
 * 大屏信息流自动上滚组件（可复用）：
 * - 内容超过视口时克隆一份做无缝循环上滚，营造实时推送的紧迫感；
 * - 内容未溢出时静止展示，不做无意义的动画；
 * - 悬停暂停便于阅读，离开后继续滚动；
 * - 通过 ResizeObserver 感知内容/视口尺寸变化（5s 轮询数据更新后自动重算时长）。
 */
const props = withDefaults(
  defineProps<{
    /** 滚动速度（px/秒） */
    speed?: number
    /** 组间留白（与消费方列表 gap 保持一致，保证接缝处间距均匀） */
    gap?: number
    /** 条目选择器：鼠标悬停时暂停滚动、放大该条目并平滑滚动至视口中心（≤300ms） */
    itemSelector?: string
  }>(),
  { speed: 24, gap: 8 },
)

const viewportRef = ref<HTMLElement | null>(null)
const trackRef = ref<HTMLElement | null>(null)
const rolling = ref(false)
const duration = ref(12)
const paused = ref(false)

let observer: ResizeObserver | null = null
let focusedEl: HTMLElement | null = null
let scrollRaf = 0

/** 悬停聚焦：标记条目（样式由消费方定义 .is-focus），并在 280ms 内平滑滚动至视口中心 */
function focusItem(el: HTMLElement) {
  if (focusedEl === el) {
    return
  }
  clearFocus()
  focusedEl = el
  el.classList.add('is-focus')
  centerItem(el)
}

function clearFocus() {
  if (focusedEl) {
    focusedEl.classList.remove('is-focus')
    focusedEl = null
  }
  cancelAnimationFrame(scrollRaf)
}

function centerItem(el: HTMLElement) {
  const viewport = viewportRef.value
  if (!viewport) {
    return
  }
  const viewRect = viewport.getBoundingClientRect()
  const itemRect = el.getBoundingClientRect()
  const start = viewport.scrollTop
  const target = start + (itemRect.top + itemRect.height / 2 - viewRect.top - viewRect.height / 2)
  if (Math.abs(target - start) < 2) {
    return
  }
  const duration = 280
  const startTime = performance.now()
  cancelAnimationFrame(scrollRaf)
  const step = (now: number) => {
    const progress = Math.min(1, (now - startTime) / duration)
    const eased = 1 - (1 - progress) ** 3
    viewport.scrollTop = start + (target - start) * eased
    if (progress < 1) {
      scrollRaf = requestAnimationFrame(step)
    }
  }
  scrollRaf = requestAnimationFrame(step)
}

function onViewportMouseover(event: MouseEvent) {
  if (!props.itemSelector) {
    return
  }
  const target = (event.target as HTMLElement).closest(props.itemSelector)
  if (target instanceof HTMLElement) {
    focusItem(target)
  }
}

function onViewportMouseleave() {
  clearFocus()
}

function measure() {
  const viewport = viewportRef.value
  const track = trackRef.value
  if (!viewport || !track) {
    return
  }
  // track 在滚动态包含克隆组，单组高度 = track 高度的一半
  const half = track.scrollHeight / 2
  rolling.value = half > viewport.clientHeight + 1
  if (rolling.value) {
    duration.value = Math.max(6, Math.round(half / props.speed))
  }
}

onMounted(() => {
  observer = new ResizeObserver(measure)
  if (viewportRef.value) {
    observer.observe(viewportRef.value)
  }
  if (trackRef.value) {
    observer.observe(trackRef.value)
  }
  measure()
})

onBeforeUnmount(() => {
  observer?.disconnect()
  observer = null
  clearFocus()
})
</script>

<template>
  <div
    class="roll-list"
    :class="{ 'is-rolling': rolling, 'is-paused': paused }"
    :style="{ '--roll-duration': `${duration}s`, '--roll-gap': `${gap}px` }"
    @mouseenter="paused = true"
    @mouseleave="paused = false"
  >
    <div
      ref="viewportRef"
      class="roll-list__viewport"
      @mouseover="onViewportMouseover"
      @mouseleave="onViewportMouseleave"
    >
      <div ref="trackRef" class="roll-list__track">
        <div class="roll-list__group">
          <slot />
        </div>
        <div v-if="rolling" class="roll-list__group" aria-hidden="true">
          <slot />
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
.roll-list {
  display: flex;
  flex: 1;
  flex-direction: column;
  min-height: 0;
}

.roll-list__viewport {
  position: relative;
  flex: 1;
  min-height: 0;
  overflow: hidden;
}

.roll-list__track {
  display: flex;
  flex-direction: column;
}

.roll-list.is-rolling .roll-list__track {
  animation: roll-up var(--roll-duration, 12s) linear infinite;
}

.roll-list.is-paused .roll-list__track {
  animation-play-state: paused;
}

.roll-list__group {
  display: flex;
  flex-direction: column;
  flex: none;
  padding-bottom: var(--roll-gap, 8px);
}

@keyframes roll-up {
  from {
    transform: translateY(0);
  }

  to {
    transform: translateY(-50%);
  }
}

@media (prefers-reduced-motion: reduce) {
  .roll-list__track {
    animation: none !important;
  }
}
</style>
