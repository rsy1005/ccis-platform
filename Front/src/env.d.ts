/// <reference types="vite/client" />

declare module '*.vue' {
  import type { DefineComponent } from 'vue'

  const component: DefineComponent
  export default component
}

declare const __APP_VERSION__: string

interface ImportMetaEnv {
  readonly VITE_API_BASE_URL: string
  readonly VITE_USE_MOCK: string
  /** 会诊室前端域名；用于校正后端误配为 localhost / 主系统同源的入会链接 */
  readonly VITE_CONSULT_ROOM_ORIGIN?: string
}
