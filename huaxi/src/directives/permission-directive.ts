import type { Directive, DirectiveBinding } from 'vue'
import { watch } from 'vue'
import { usePermissionStore } from '@/stores/permission-store'

type PermissionValue = string | string[]

interface PermissionHost extends HTMLElement {
  permissionStop?: () => void
  permissionValue?: PermissionValue
}

function readAllowed(value: PermissionValue | undefined) {
  if (value === undefined || (Array.isArray(value) && value.length === 0)) {
    return true
  }
  const store = usePermissionStore()
  const codes = Array.isArray(value) ? value : [value]
  return store.hasEvery(codes)
}

function apply(el: PermissionHost) {
  el.style.display = readAllowed(el.permissionValue) ? '' : 'none'
}

function remember(el: PermissionHost, binding: DirectiveBinding<PermissionValue>) {
  el.permissionValue = binding.value
  apply(el)
}

export const permissionDirective: Directive<PermissionHost, PermissionValue> = {
  mounted(el, binding) {
    remember(el, binding)
    const store = usePermissionStore()
    el.permissionStop = watch(
      () => store.codes,
      () => apply(el),
    )
  },
  updated(el, binding) {
    remember(el, binding)
  },
  unmounted(el) {
    el.permissionStop?.()
    el.permissionStop = undefined
  },
}
