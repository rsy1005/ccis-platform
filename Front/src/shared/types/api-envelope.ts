/**
 * 框架统一响应包装。与后端 `app/Support/Result.php` 一致：
 * `code / msg / data / success / trace_id`。
 *
 * `code` 为 0 表示成功，非 0 表示失败；失败原因读 `msg`。
 * `trace_id` 链路追踪号，同时通过响应头 `X-Request-Id` 回传，排障时报这个号。
 */
export interface ApiEnvelope<T> {
  code: number
  msg: string
  data: T
  success: boolean
  trace_id?: string
}
