import type { RouteLocationRaw } from 'vue-router'

export {}

declare module 'vue-router' {
  interface RouteMeta {
    title?: string
    public?: boolean
    permission?: string
    /** 上一级页面，供 PageBack 返回使用。 */
    back?: RouteLocationRaw
    /** 返回按钮文案，默认「返回上一级」。 */
    backLabel?: string
  }
}
