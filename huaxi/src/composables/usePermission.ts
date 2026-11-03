import { computed } from 'vue'
import { usePermissionStore } from '@/stores/permission-store'

export function usePermission() {
  const store = usePermissionStore()

  function hasPermission(code: string | string[]) {
    const required = Array.isArray(code) ? code : [code]
    if (required.length === 0) {
      return true
    }
    return store.hasEvery(required)
  }

  return {
    hasPermission,
    loaded: computed(() => store.loaded),
  }
}
