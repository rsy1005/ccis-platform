<script setup lang="ts">
import { computed } from 'vue'

/** 波形类型：ecg 心电 / resp 呼吸 */
type WaveKind = 'ecg' | 'resp'

const props = withDefaults(
  defineProps<{
    kind?: WaveKind
    /** 波形颜色 */
    color?: string
  }>(),
  {
    kind: 'ecg',
    color: '#22c55e',
  },
)

const VIEW_WIDTH = 600
const VIEW_HEIGHT = 80

/**
 * 一拍心电波形（P-QRS-T），x 跨 300px，基线 y=46。
 * 形状为演示示意，不代表真实采样数据。
 */
function ecgBeat(offset: number): string {
  const x = (n: number) => n + offset
  return [
    `M ${x(0)} 46`,
    `L ${x(56)} 46`,
    `Q ${x(70)} 32 ${x(86)} 46`, // P 波
    `L ${x(118)} 46`,
    `L ${x(126)} 52`,
    `L ${x(136)} 10`, // R 波
    `L ${x(148)} 62`,
    `L ${x(158)} 46`, // QRS 回落
    `Q ${x(184)} 28 ${x(212)} 46`, // T 波
    `L ${x(300)} 46`,
  ].join(' ')
}

/** 呼吸正弦波，周期 200px，围绕基线 y=40。 */
function buildRespPath(): string {
  const parts: string[] = ['M 0 40']
  let x = 0
  let up = true
  while (x < VIEW_WIDTH) {
    parts.push(
      up
        ? `C ${x + 25} 14 ${x + 75} 14 ${x + 100} 40`
        : `C ${x + 25} 66 ${x + 75} 66 ${x + 100} 40`,
    )
    x += 100
    up = !up
  }
  return parts.join(' ')
}

const wavePath = computed(() => {
  if (props.kind === 'resp') {
    return buildRespPath()
  }
  return `${ecgBeat(0)} ${ecgBeat(300)}`
})
</script>

<template>
  <svg
    class="ecg-wave"
    :viewBox="`0 0 ${VIEW_WIDTH} ${VIEW_HEIGHT}`"
    preserveAspectRatio="none"
    xmlns="http://www.w3.org/2000/svg"
  >
    <g class="ecg-wave__scroll">
      <path :d="wavePath" :stroke="color" />
      <path :d="wavePath" :stroke="color" :transform="`translate(${VIEW_WIDTH})`" />
    </g>
  </svg>
</template>

<style scoped lang="scss">
.ecg-wave {
  display: block;
  width: 100%;
  height: 100%;
  background: #0b1220;

  path {
    fill: none;
    stroke-width: 2;
    stroke-linejoin: round;
    stroke-linecap: round;
    vector-effect: non-scaling-stroke;
  }
}

.ecg-wave__scroll {
  animation: ecg-wave-move 6s linear infinite;
}

@keyframes ecg-wave-move {
  to {
    transform: translateX(-600px);
  }
}
</style>
