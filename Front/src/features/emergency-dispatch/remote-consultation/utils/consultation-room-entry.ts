// 模块 远程会诊 · 进入会诊室统一入口 · 供列表页 / 发起页 / 工作区页调用
// 职责 按 01B §4.4 解析入会链接（workspace.joinUrl 优先，为 null 时 join-link 补签）并跳转会诊室前端
import {
  fetchConsultationJoinUrl,
  fetchConsultationWorkspace,
} from '@/shared/api/consultation-api'

/** 会诊室前端默认域名（01B §4.7）；部署环境可用 VITE_CONSULT_ROOM_ORIGIN 覆盖 */
const DEFAULT_ROOM_ORIGIN = 'https://chat.augensternchat.cn'

function isLoopback(hostname: string) {
  return hostname === 'localhost' || hostname === '127.0.0.1' || hostname === '[::1]'
}

function configuredRoomOrigin(): string | null {
  const raw = (import.meta.env.VITE_CONSULT_ROOM_ORIGIN ?? '').trim()
  return raw || DEFAULT_ROOM_ORIGIN
}

/**
 * 校正入会链接前端基址。
 *
 * 会诊室服务端若把 `consultation.room-url` 配成 localhost 或主系统同源域名，
 * 浏览器打开 `/{#}/join/...` 会被主系统 history 路由接管（显示首页/空白）。
 * 这里按配置的会诊室域名改写前端基址，房间与票据仍在原会诊室服务上，无需重签。
 */
export function normalizeConsultationJoinUrl(raw: string): string {
  try {
    const url = new URL(raw, window.location.origin)
    const target = configuredRoomOrigin()
    if (!target) {
      return url.toString()
    }
    const room = new URL(target)
    const pointsToLocalRoom = isLoopback(url.hostname) && !isLoopback(room.hostname)
    const pointsToMainSystem =
      url.origin === window.location.origin && url.pathname === '/' && room.origin !== url.origin
    if (!pointsToLocalRoom && !pointsToMainSystem) {
      return url.toString()
    }
    return `${room.origin}${url.pathname}${url.search}${url.hash}`
  } catch {
    return raw
  }
}

/** 跳转到会诊室前端地址（已校正前端基址），供发起成功与入会共用。 */
export function openConsultationRoomUrl(raw: string): void {
  window.location.assign(normalizeConsultationJoinUrl(raw))
}

/** 解析当前用户进入会诊室的链接：工作区 joinUrl 优先，为 null 时调 §3.7 现签一次。 */
export async function resolveConsultationJoinUrl(id: string | number): Promise<string> {
  const workspace = await fetchConsultationWorkspace(id)
  if (workspace.joinUrl) {
    return workspace.joinUrl
  }
  const link = await fetchConsultationJoinUrl(id)
  if (!link.joinUrl) {
    throw new Error('音视频未就绪，暂时无法进入会诊室，请稍后重试')
  }
  return link.joinUrl
}

/**
 * 跳转到会诊室前端（外部页面）。
 *
 * 01B §4.6：会诊室属于独立前端，主系统只负责跳转，不自行拼接票据。
 */
export async function enterConsultationRoom(id: string | number): Promise<void> {
  const url = await resolveConsultationJoinUrl(id)
  openConsultationRoomUrl(url)
}
