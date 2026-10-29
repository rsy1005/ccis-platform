import { computed, ref } from 'vue'

export function usePagination(initial?: { pageNum?: number; pageSize?: number }) {
  const pageNum = ref(initial?.pageNum ?? 1)
  const pageSize = ref(initial?.pageSize ?? 10)
  const total = ref(0)

  const params = computed(() => ({
    pageNum: pageNum.value,
    pageSize: pageSize.value,
  }))

  function setTotal(value: number) {
    total.value = value
  }

  function resetPage() {
    pageNum.value = 1
  }

  function onPageChange(page: number) {
    pageNum.value = page
  }

  function onPageSizeChange(size: number) {
    pageSize.value = size
    pageNum.value = 1
  }

  return {
    pageNum,
    pageSize,
    total,
    params,
    setTotal,
    resetPage,
    onPageChange,
    onPageSizeChange,
  }
}
