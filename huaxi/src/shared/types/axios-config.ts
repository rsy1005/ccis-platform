export {}

declare module 'axios' {
  export interface AxiosRequestConfig {
    /** 为 true 时不弹出全局错误提示，由调用方处理 */
    silent?: boolean
  }
}
