import type { Ref } from 'vue'
import * as echarts from 'echarts'
import { onBeforeUnmount } from 'vue'

/**
 * ECharts 生命周期封装：懒初始化、容器尺寸自适应、组件卸载时销毁。
 */
export function useECharts(container: Ref<HTMLElement | null>) {
  let chart: echarts.ECharts | null = null
  let observer: ResizeObserver | null = null

  function setOption(option: echarts.EChartsOption, notMerge = true) {
    const el = container.value
    if (!el) {
      return
    }
    if (!chart) {
      chart = echarts.init(el)
      observer = new ResizeObserver(() => chart?.resize())
      observer.observe(el)
    }
    chart.setOption(option, notMerge)
  }

  function resize() {
    chart?.resize()
  }

  onBeforeUnmount(() => {
    observer?.disconnect()
    observer = null
    chart?.dispose()
    chart = null
  })

  return { setOption, resize }
}

/** 与全局色彩系统一致的图表取值（canvas 内无法使用 CSS 变量） */
export const CHART_COLORS = {
  primary: '#0d9488',
  secondary: '#0e7490',
  blue: '#2563eb',
  violet: '#7c3aed',
  orange: '#f97316',
  orangeDeep: '#c2410c',
  red: '#dc2626',
  slate: '#64748b',
  text: '#1e293b',
  textSecondary: '#64748b',
  textPlaceholder: '#94a3b8',
  axisLine: '#e2e8f0',
  splitLine: '#f1f5f9',
  tooltipBg: '#ffffff',
  success: '#16a34a',
  successBg: 'rgba(34, 197, 94, 0.10)',
  warningBg: 'rgba(249, 115, 22, 0.10)',
  dangerBg: 'rgba(239, 68, 68, 0.08)',
} as const
