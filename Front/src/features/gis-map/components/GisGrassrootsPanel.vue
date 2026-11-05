<script setup lang="ts">
import { computed } from 'vue'

/**
 * 大屏数据组件：基层远程监护态势。
 * 数据来源：基层远程监护总览接口的 stats（协作机构、在线机构、监护人次与病情分布）。
 * 展示结构复用大屏统一卡片样式 gis-data-card（样式定义在 GisMapView.vue 全局样式块）。
 */
interface DataChip {
  label: string
  value: number | string
  tone?: 'danger' | 'warn' | 'ok'
}

const props = defineProps<{
  /** 基层监护统计（GrassrootsMonitorOverview.stats），null 显示占位符 */
  stats: {
    institutionCount: number
    online: number
    feedCount: number
    criticalCount: number
    attentionCount: number
    stableCount: number
  } | null
}>()

const chips = computed<DataChip[]>(() => [
  { label: '协作机构', value: props.stats?.institutionCount ?? '—' },
  { label: '在线机构', value: props.stats?.online ?? '—', tone: 'ok' },
  { label: '监护人次', value: props.stats?.feedCount ?? '—' },
  { label: '危重', value: props.stats?.criticalCount ?? '—', tone: 'danger' },
  { label: '关注', value: props.stats?.attentionCount ?? '—', tone: 'warn' },
  { label: '稳定', value: props.stats?.stableCount ?? '—' },
])
</script>

<template>
  <section class="gis-data-card">
    <h3 class="gis-data-card__title">
      <i />基层远程监护
    </h3>
    <div class="gis-data-card__chips">
      <div
        v-for="chip in chips"
        :key="chip.label"
        class="gis-data-card__chip"
        :class="chip.tone ? `is-${chip.tone}` : undefined"
      >
        <strong>{{ chip.value }}</strong>
        <span>{{ chip.label }}</span>
      </div>
    </div>
  </section>
</template>
