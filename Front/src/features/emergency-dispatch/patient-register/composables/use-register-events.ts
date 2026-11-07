import type { EventListItem } from '@/features/emergency-dispatch/event-list/types/event'
import { ref } from 'vue'
import { fetchEventListPage } from '@/shared/api/event-api'

/**
 * 登记页「关联急救事件」下拉的选项来源。
 * 只取最近 50 条，已关闭的事件后端拒绝绑定患者，会在选项里置灰。
 */
export function useRegisterEvents() {
  const events = ref<EventListItem[]>([])
  const loading = ref(false)
  const failed = ref(false)

  async function load() {
    loading.value = true
    failed.value = false
    try {
      // silent：加载失败只在表单里提示，不弹全局错误。
      const page = await fetchEventListPage({ pageNum: 1, pageSize: 50 }, { silent: true })
      events.value = page.list
    } catch {
      events.value = []
      failed.value = true
    } finally {
      loading.value = false
    }
  }

  return { events, loading, failed, load }
}
