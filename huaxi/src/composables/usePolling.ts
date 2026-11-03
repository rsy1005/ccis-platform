import { onActivated, onDeactivated, onMounted, onScopeDispose } from 'vue'

interface PollingOptions {
  /** 轮询间隔，默认 5000 毫秒。 */
  interval?: number
  /** 启动后是否立即执行一次，默认 true。 */
  immediate?: boolean
  /** 页面隐藏时是否暂停，默认 true。 */
  pauseWhenHidden?: boolean
  /** 单次轮询失败时的回调；不传则静默忽略，避免定时器反复抛错。 */
  onError?: (error: unknown) => void
}

/**
 * 轮询封装：统一负责启动、停止、页面隐藏暂停和组件卸载清理。
 * 传入的 task 会收到 AbortSignal，异步返回后应先判断 signal.aborted 再写状态。
 */
export function usePolling(
  task: (signal: AbortSignal) => Promise<void> | void,
  options: PollingOptions = {},
) {
  const { interval = 5000, immediate = true, pauseWhenHidden = true, onError } = options

  let timer: ReturnType<typeof setInterval> | null = null
  let controller: AbortController | null = null
  let inFlight = false
  let disposed = false
  let shouldPoll = false

  function stopTimer() {
    if (timer !== null) {
      clearInterval(timer)
      timer = null
    }
  }

  function startTimer() {
    stopTimer()
    if (disposed || !shouldPoll) {
      return
    }
    timer = setInterval(() => {
      void run()
    }, interval)
  }

  async function run() {
    if (disposed || inFlight) {
      return
    }
    if (pauseWhenHidden && document.hidden) {
      return
    }
    inFlight = true
    controller = new AbortController()
    const currentController = controller
    try {
      await task(currentController.signal)
    } catch (error) {
      if (!currentController.signal.aborted) {
        onError?.(error)
      }
    } finally {
      if (controller === currentController) {
        controller = null
      }
      inFlight = false
    }
  }

  function start() {
    if (disposed) {
      return
    }
    shouldPoll = true
    startTimer()
    if (immediate) {
      void run()
    }
  }

  function stop() {
    shouldPoll = false
    stopTimer()
    controller?.abort()
    controller = null
  }

  function handleVisibilityChange() {
    if (document.hidden) {
      stopTimer()
      return
    }
    if (disposed || !shouldPoll) {
      return
    }
    startTimer()
    void run()
  }

  onMounted(() => {
    document.addEventListener('visibilitychange', handleVisibilityChange)
    start()
  })

  onActivated(start)
  onDeactivated(stop)

  onScopeDispose(() => {
    disposed = true
    stop()
    document.removeEventListener('visibilitychange', handleVisibilityChange)
  })

  return { start, stop, run }
}
