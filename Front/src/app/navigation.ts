import type { Component } from 'vue'
import type { LocationQuery } from 'vue-router'
import {
  Bell,
  DataAnalysis,
  FirstAidKit,
  MapLocation,
  Notebook,
  Setting,
  VideoCamera,
} from '@element-plus/icons-vue'

export interface NavItem {
  id: string
  label: string
  path: string
  query?: Record<string, string>
  /** 前缀匹配的详情页路径，命中时沿用该导航项高亮（不影响一级、二级导航展示）。 */
  matchPrefixes?: string[]
}

export interface NavGroup {
  key: string
  label: string
  icon: Component
  items: NavItem[]
}

export const navGroups: NavGroup[] = [
  {
    key: 'gis',
    label: '监控大屏',
    icon: DataAnalysis,
    items: [{ id: 'gis-map', label: '监控大屏', path: '/gis-map' }],
  },
  {
    key: 'emergency',
    label: '智慧急救调度',
    icon: MapLocation,
    items: [
      { id: 'dispatch-realtime', label: '实时出警', path: '/dispatch' },
      { id: 'dispatch-list', label: '救护车列表', path: '/dispatch/list' },
      { id: 'dispatch-events', label: '事件列表', path: '/dispatch/events' },
      { id: 'patients', label: '患者列表', path: '/patients' },
      { id: 'patient-register', label: '患者登记', path: '/patients/register' },
      { id: 'consultations', label: '远程会诊', path: '/consultations' },
    ],
  },
  {
    key: 'warning',
    label: '院内早期预警',
    icon: Bell,
    items: [
      { id: 'warning', label: '预警总览', path: '/warning' },
      { id: 'warning-records', label: '预警记录', path: '/warning/records' },
      {
        id: 'warning-departments',
        label: '科室监控',
        path: '/warning/departments',
        matchPrefixes: ['/warning/departments/'],
      },
      { id: 'patients-focus', label: '重点关注', path: '/warning/focus-patients' },
    ],
  },
  {
    key: 'critical',
    label: '县域智慧重症',
    icon: FirstAidKit,
    items: [
      { id: 'transfers', label: '医院转诊', path: '/transfers' },
      { id: 'critical', label: '重症监护', path: '/critical' },
      { id: 'beds', label: '床位全景', path: '/beds' },
      {
        id: 'critical-grassroots',
        label: '基层远程监护',
        path: '/critical/grassroots-monitor',
        matchPrefixes: ['/critical/grassroots-monitor/'],
      },
      { id: 'devices', label: '床旁设备', path: '/devices' },
      { id: 'organizations', label: '协作机构', path: '/organizations' },
      {
        id: 'consultations-grassroots',
        label: '基层会诊',
        path: '/consultations/grassroots',
        matchPrefixes: ['/consultations/grassroots/'],
      },
    ],
  },
  {
    key: 'centers',
    label: '五大中心',
    icon: FirstAidKit,
    items: [{ id: 'centers', label: '五大中心', path: '/centers' }],
  },
  {
    key: 'quality',
    label: '智能医疗质控',
    icon: DataAnalysis,
    items: [
      { id: 'quality', label: '质控整改看板', path: '/medical-quality' },
      { id: 'quality-reports', label: '业务统计', path: '/medical-quality/reports' },
      { id: 'quality-standards', label: '质控标准管理', path: '/medical-quality/standards' },
      { id: 'quality-rules', label: '质控规则管理', path: '/medical-quality/rules' },
    ],
  },
  {
    key: 'dr',
    label: '基层医声 Dr.',
    icon: VideoCamera,
    items: [{ id: 'dr-videos', label: '视频展示', path: '/dr' }],
  },
  {
    key: 'handover',
    label: '交班中心',
    icon: Notebook,
    items: [
      {
        id: 'handover-workbench',
        label: '交班工作台',
        path: '/handover',
        matchPrefixes: ['/handover/shift/'],
      },
      {
        id: 'handover-board',
        label: '患者台账',
        path: '/handover/board',
        matchPrefixes: ['/handover/special/'],
      },
      { id: 'handover-export', label: '交班本导出', path: '/handover/export' },
      { id: 'handover-duty-queues', label: '值班队列', path: '/handover/duty-queues' },
      { id: 'handover-settings', label: '交班设置', path: '/handover/settings' },
    ],
  },
  {
    key: 'config',
    label: '系统配置',
    icon: Setting,
    items: [
      { id: 'config-departments', label: '科室管理', path: '/config/departments' },
      { id: 'config-users', label: '用户管理', path: '/config/users' },
      { id: 'config-experts', label: '专家管理', path: '/config/experts' },
      { id: 'config-roles', label: '角色权限', path: '/config/roles' },
      { id: 'config-integration', label: '外部系统接入', path: '/config/integration' },
      { id: 'config-audit', label: '操作审计日志', path: '/config/audit' },
      { id: 'config-videos', label: '视频管理', path: '/config/videos' },
    ],
  },
]

function sameQuery(expected: Record<string, string> | undefined, current: LocationQuery) {
  if (!expected) {
    return Object.keys(current).length === 0
  }
  return Object.entries(expected).every(([key, value]) => String(current[key] ?? '') === value)
}

function pathMatches(item: NavItem, path: string) {
  if (item.path === path) {
    return true
  }
  return item.matchPrefixes?.some((prefix) => path.startsWith(prefix)) ?? false
}

export function findNavItem(path: string, query: LocationQuery) {
  return navGroups
    .flatMap((group) => group.items)
    .find((item) => pathMatches(item, path) && sameQuery(item.query, query))
}

export function findNavGroup(path: string, query: LocationQuery) {
  return navGroups.find((group) =>
    group.items.some((item) => pathMatches(item, path) && sameQuery(item.query, query)),
  )
}

export function findNavItemById(id: string) {
  return navGroups.flatMap((group) => group.items).find((item) => item.id === id)
}
