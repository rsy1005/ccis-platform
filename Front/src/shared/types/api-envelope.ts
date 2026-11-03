/** 框架统一响应包装。真实字段以后端接口文档为准，不一致时先改拦截器并通知后端修正文档。 */
export interface ApiEnvelope<T> {
  code: number
  message: string
  data: T
}
