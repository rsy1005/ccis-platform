<script setup lang="ts">
import { computed } from 'vue'

/**
 * 大屏数据组件：床位与重症资源态势。
 * 数据来源：床位总览接口的 stats（全县床位）+ ICU 床位列表（重症在床/空床）。
 * 展示结构复用大屏统一卡片样式 gis-data-card（样式定义在 GisMapView.vue 全局样式块）。
 */
interface DataChip {
  label: string
  value: number | string
  tone?: 'danger' | 'warn' | 'ok'
}

const props = defineProps<{
  /** 全县床位统计（BedOverview.stats），null 显示占位符 */
  stats: {
    total: number
    occupied: number
    available: number
    maintenance: number
  } | null
  /** 重症在床人数（icuBeds 中已有患者计数） */
  icuPatients: number | null
  /** 重症床位总数 */
  icuTotal: number | null
}>()

const chips = computed<DataChip[]>(() => [
  { label: '床位总数', value: props.stats?.total ?? '—' },
  { label: '已占用', value: props.stats?.occupied ?? '—' },
  { label: '空闲', value: props.stats?.available ?? '—' },
  { label: '维护中', value: props.stats?.maintenance ?? '—' },
  { label: '重症在床', value: props.icuPatients ?? '—', tone: 'danger' },
  {
    label: '重症空床',
    value:
      props.icuTotal !== null && props.icuPatients !== null
        ? props.icuTotal - props.icuPatients
        : '—',
    tone: 'ok',
  },
])
</script>

<template>
  <section class="gis-data-card">
    <h3 class="gis-data-card__title">
      <i />床位与重症资源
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
