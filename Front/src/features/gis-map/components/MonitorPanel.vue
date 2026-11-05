<script setup lang="ts">
withDefaults(
  defineProps<{
    title: string
    /** body 是否内部滚动；false 时交给 AutoRollList 等子元素接管滚动（隐藏滚动条、裁切内容） */
    scroll?: boolean
  }>(),
  { scroll: true },
)
</script>

<template>
  <section class="m-panel">
    <header class="m-panel__head">
      <i class="m-panel__mark" />
      <h3 class="m-panel__title">{{ title }}</h3>
      <div class="m-panel__action">
        <slot name="action" />
      </div>
    </header>
    <div class="m-panel__body" :class="{ 'm-panel__body--clip': !scroll }">
      <slot />
    </div>
  </section>
</template>

<style scoped lang="scss">
.m-panel {
  display: flex;
  /* 作为聚焦工具条（绝对定位）的定位基准 */
  position: relative;
  /* 内容为基准高度、可伸展可收缩，但不低于最小高度；
     各面板最小高度之和超出侧栏时，侧栏整体可滚（滚动条隐藏、滚轮可用） */
  flex: 1 1 auto;
  min-height: 160px;
  flex-direction: column;
  overflow: hidden;
  background: var(--gis-panel);
  border: 1px solid var(--gis-line);
  border-radius: 6px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
}

.m-panel__head {
  display: flex;
  flex: none;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-bottom: 1px solid var(--gis-line);
}

.m-panel__mark {
  width: 10px;
  height: 10px;
  flex: none;
  background: var(--gis-cyan);
  clip-path: polygon(0 0, 100% 0, 100% 100%);
}

.m-panel__title {
  margin: 0;
  font-size: 1.08em;
  font-weight: 600;
  color: var(--gis-text);
}

.m-panel__action {
  margin-left: auto;
}

.m-panel__body {
  flex: 1;
  min-height: 0;
  padding: 12px 14px;
  overflow-y: auto;
  scrollbar-width: none;

  &::-webkit-scrollbar {
    display: none;
  }
}

/* 滚动交给 AutoRollList 接管：body 只做裁切容器 */
.m-panel__body--clip {
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
</style>
