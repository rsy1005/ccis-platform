<script setup lang="ts" generic="T extends object">
import { onMounted, onUnmounted, ref } from 'vue'

const props = withDefaults(
  defineProps<{
    data: T[]
    loading: boolean
    total: number
    pageNum: number
    pageSize: number
    rowKey?: string
  }>(),
  {
    rowKey: 'id',
  },
)

const emit = defineEmits<{
  pageChange: [page: number]
  pageSizeChange: [size: number]
}>()

const bodyRef = ref<HTMLElement>()
const tableHeight = ref(320)
let observer: ResizeObserver | undefined

function updateHeight() {
  if (!bodyRef.value) {
    return
  }
  tableHeight.value = Math.max(240, Math.floor(bodyRef.value.clientHeight))
}

onMounted(() => {
  updateHeight()
  observer = new ResizeObserver(() => updateHeight())
  if (bodyRef.value) {
    observer.observe(bodyRef.value)
  }
})

onUnmounted(() => {
  observer?.disconnect()
})
</script>

<template>
  <section class="data-table">
    <div v-if="$slots.toolbar" class="data-table__toolbar">
      <slot name="toolbar" />
    </div>
    <div ref="bodyRef" class="data-table__body">
      <el-table
        v-loading="props.loading"
        :data="props.data"
        :height="tableHeight"
        :row-key="props.rowKey"
        border
        empty-text="暂无数据"
      >
        <slot />
      </el-table>
    </div>
    <div class="data-table__pager">
      <el-pagination
        background
        layout="total, sizes, prev, pager, next, jumper"
        :total="props.total"
        :current-page="props.pageNum"
        :page-size="props.pageSize"
        :page-sizes="[10, 20, 50]"
        @current-change="emit('pageChange', $event)"
        @size-change="emit('pageSizeChange', $event)"
      />
    </div>
  </section>
</template>

<style scoped lang="scss">
.data-table {
  display: flex;
  flex-direction: column;
  min-height: 0;
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border-radius: var(--border-radius-base);
}

.data-table__toolbar {
  display: flex;
  gap: var(--spacing-sm);
  margin-bottom: var(--spacing-md);
}

.data-table__body {
  flex: 1;
  min-height: 240px;
}

.data-table__pager {
  display: flex;
  justify-content: flex-end;
  padding-top: var(--spacing-md);
}
</style>
