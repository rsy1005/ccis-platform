import type { RouteLocationRaw } from 'vue-router'
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

/**
 * 子页面返回上一级。
 * 返回目标取路由 meta.back；若浏览历史上一页正好是它则回退，
 * 否则直接跳转，保证从外部链接直接打开子页面时也能返回。
 */
export function useBackNavigation() {
  const route = useRoute()
  const router = useRouter()

  const target = computed<RouteLocationRaw | undefined>(() => route.meta.back)
  const label = computed(() => route.meta.backLabel ?? '返回上一级')

  function goBack() {
    if (!target.value) {
      return
    }
    const resolved = router.resolve(target.value)
    if (router.options.history.state.back === resolved.fullPath) {
      router.back()
      return
    }
    void router.push(target.value)
  }

  return { target, label, goBack }
}
