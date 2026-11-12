<!-- 通用组件 患者危机状态标签 · Props: level(1~4，数字越小越危重) · 列表/详情等多场景复用；颜色/图标/文案全部来自 constants/crisis-level.ts 本地映射，后端字段就绪后仅数据层回填，本组件不动 -->
<script setup lang="ts">
import type { Component } from 'vue'
import type { CrisisIcon } from '@/constants/crisis-level'
import {
  CircleCheckFilled,
  CircleCloseFilled,
  InfoFilled,
  WarningFilled,
} from '@element-plus/icons-vue'
import { computed } from 'vue'
import { resolveCrisisMeta } from '@/constants/crisis-level'

const props = withDefaults(
  defineProps<{
    /** 危机等级 1~4；null / undefined 视为未评估 */
    level?: number | null
    /** 紧凑模式：只展示「Ⅰ级」短文案，适配窄屏 / 高密度表格 */
    compact?: boolean
    /** 未评估时是否整个隐藏（详情页预留位用，列表默认展示灰色「未评估」） */
    hideUnassessed?: boolean
  }>(),
  { level: null, compact: false, hideUnassessed: false },
)

/** 图标名 → Element Plus 图标组件 */
const ICONS: Record<CrisisIcon, Component> = {
  warning: WarningFilled,
  'circle-close': CircleCloseFilled,
  info: InfoFilled,
  'circle-check': CircleCheckFilled,
}

/** 未评估 / 未知等级的展示内容，颜色走中性 Token */
const UNASSESSED_LABEL = '未评估'

const meta = computed(() => resolveCrisisMeta(props.level))

const visible = computed(() => meta.value !== null || !props.hideUnassessed)

const toneClass = computed(() => (meta.value ? `crisis-tag--${meta.value.tone}` : 'crisis-tag--muted'))

const iconComponent = computed(() => (meta.value ? ICONS[meta.value.icon] : null))

const label = computed(() => {
  if (!meta.value) {
    return UNASSESSED_LABEL
  }
  return props.compact ? meta.value.shortLabel : meta.value.label
})
</script>

<template>
  <span v-if="visible" class="crisis-tag" :class="[toneClass, { 'is-compact': compact }]">
    <el-icon v-if="iconComponent" class="crisis-tag__icon" :size="12">
      <component :is="iconComponent" />
    </el-icon>
    <span class="crisis-tag__label">{{ label }}</span>
  </span>
</template>

<style scoped lang="scss">
/* 颜色全部取自全局 --color-* 语义变量，随主题切换；不用任何硬编码色值 */
.crisis-tag {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  max-width: 100%;
  padding: 2px 10px;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--font-size-xs);
  line-height: 18px;
  white-space: nowrap;
  vertical-align: middle;
}

.crisis-tag__icon {
  flex: none;
}

.crisis-tag__label {
  overflow: hidden;
  text-overflow: ellipsis;
}

/* 每级独立视觉：底色 12% / 描边 32% / 图标与文字同色调，色弱下靠图标再区分一层 */
.crisis-tag--danger {
  background: color-mix(in srgb, var(--color-danger) 12%, transparent);
  border-color: color-mix(in srgb, var(--color-danger) 32%, transparent);
  color: var(--color-danger);
}

.crisis-tag--warning {
  background: color-mix(in srgb, var(--color-warning) 12%, transparent);
  border-color: color-mix(in srgb, var(--color-warning) 32%, transparent);
  color: var(--color-warning);
}

.crisis-tag--info {
  background: color-mix(in srgb, var(--color-info) 14%, transparent);
  border-color: color-mix(in srgb, var(--color-info) 36%, transparent);
  color: var(--color-info);
}

.crisis-tag--success {
  background: color-mix(in srgb, var(--color-success) 12%, transparent);
  border-color: color-mix(in srgb, var(--color-success) 32%, transparent);
  color: var(--color-success);
}

.crisis-tag--muted {
  background: var(--color-bg-muted);
  border-color: var(--color-border);
  color: var(--color-text-disabled);
}

/* 紧凑模式：窄屏 / 密集表格下缩小内边距 */
.crisis-tag.is-compact {
  padding: 1px 8px;
}
</style>
