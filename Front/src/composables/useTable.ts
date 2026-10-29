import type { Ref } from 'vue'
import type { PageData, PageQuery } from '@/shared/types/page-result'
import { onMounted, ref } from 'vue'
import { useDebounceFn } from '@/composables/useDebounce'
import { usePagination } from '@/composables/usePagination'

interface UseTableOptions<T, Q extends object> {
  defaultQuery: Q
  fetchFn: (params: Q & PageQuery) => Promise<PageData<T>>
  immediate?: boolean
  debounceMs?: number
}

export function useTable<T, Q extends object>(options: UseTableOptions<T, Q>) {
  const loading = ref(false)
  const list = ref<T[]>([])
  const query = ref({ ...options.defaultQuery }) as Ref<Q>
  const pagination = usePagination()
  let seq = 0

  function cloneQuery() {
    return { ...options.defaultQuery }
  }

  async function fetchData() {
    const current = ++seq
    loading.value = true
    try {
      const result = await options.fetchFn({
        ...query.value,
        pageNum: pagination.pageNum.value,
        pageSize: pagination.pageSize.value,
      })
      if (current !== seq) {
        return result
      }
      const maxPage = Math.max(1, Math.ceil(result.total / pagination.pageSize.value))
      if (pagination.pageNum.value > maxPage) {
        pagination.pageNum.value = maxPage
        return fetchData()
      }
      list.value = result.list
      pagination.setTotal(result.total)
      return result
    } finally {
      if (current === seq) {
        loading.value = false
      }
    }
  }

  async function search() {
    pagination.resetPage()
    await fetchData()
  }

  const searchDebounced = useDebounceFn(() => {
    void search()
  }, options.debounceMs ?? 300)

  async function reset() {
    query.value = cloneQuery()
    pagination.resetPage()
    await fetchData()
  }

  async function refresh() {
    await fetchData()
  }

  function handlePageChange(page: number) {
    pagination.onPageChange(page)
    void fetchData()
  }

  function handlePageSizeChange(size: number) {
    pagination.onPageSizeChange(size)
    void fetchData()
  }

  onMounted(() => {
    if (options.immediate !== false) {
      void fetchData()
    }
  })

  return {
    loading,
    list,
    query,
    pageNum: pagination.pageNum,
    pageSize: pagination.pageSize,
    total: pagination.total,
    search,
    searchDebounced,
    reset,
    refresh,
    handlePageChange,
    handlePageSizeChange,
  }
}
