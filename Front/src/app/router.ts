import type { RouteRecordRaw } from 'vue-router'
import { createRouter, createWebHistory } from 'vue-router'
import { findNavItem } from '@/app/navigation'
import { APP_DOCUMENT_TITLE } from '@/constants/app'
import { usePermissionStore } from '@/stores/permission-store'
import { useUserStore } from '@/stores/user-store'

const routes: RouteRecordRaw[] = [
  // 登录页路由
  {
    path: '/login',
    name: 'login',
    component: () => import('@/features/auth/LoginView.vue'),
    meta: { public: true, title: '登录' },
  },
  // 主应用路由
  {
    path: '/',
    component: () => import('@/app/layouts/AdminLayout.vue'),
    redirect: '/login',
    children: [
      // 智慧急救调度
      {
        path: 'dispatch',
        component: () => import('@/app/layouts/RouteGroup.vue'),
        meta: { title: '智慧急救调度', topNav: 'emergency', icon: 'MapLocation' },
        children: [
          {
            path: '',
            name: 'dispatch-realtime',
            component: () =>
              import('@/features/emergency-dispatch/realtime-dispatch/RealtimeDispatchView.vue'),
            meta: { title: '实时出警', topNav: 'emergency', icon: 'MapLocation' },
          },
          {
            path: 'list',
            name: 'dispatch-list',
            component: () =>
              import('@/features/emergency-dispatch/dispatch-list/DispatchListView.vue'),
            meta: { title: '救护车列表', topNav: 'emergency', icon: 'MapLocation' },
          },
          {
            path: 'events',
            name: 'dispatch-events',
            component: () => import('@/features/emergency-dispatch/event-list/EventListView.vue'),
            meta: { title: '事件列表', topNav: 'emergency', icon: 'MapLocation' },
          },
        ],
      },
      {
        path: 'patients',
        component: () => import('@/app/layouts/RouteGroup.vue'),
        meta: { title: '患者管理', topNav: 'emergency', icon: 'MapLocation' },
        children: [
          {
            path: '',
            name: 'patients',
            component: () =>
              import('@/features/emergency-dispatch/patient-list/PatientListView.vue'),
            meta: { title: '患者列表', topNav: 'emergency', icon: 'MapLocation' },
          },
          {
            path: 'register',
            name: 'patient-register',
            component: () =>
              import('@/features/emergency-dispatch/patient-register/PatientRegisterView.vue'),
            meta: { title: '患者登记', topNav: 'emergency', icon: 'MapLocation' },
          },
          {
            path: ':id',
            name: 'patient-detail',
            component: () =>
              import('@/features/emergency-dispatch/patient-detail/PatientDetailView.vue'),
            meta: {
              title: '患者详情',
              topNav: 'emergency',
              icon: 'MapLocation',
              back: { name: 'patients' },
              backLabel: '返回患者列表',
            },
          },
        ],
      },
      {
        path: 'consultations',
        component: () => import('@/app/layouts/RouteGroup.vue'),
        meta: { title: '远程会诊', topNav: 'emergency', icon: 'MapLocation' },
        children: [
          {
            path: '',
            name: 'consultations',
            component: () =>
              import('@/features/emergency-dispatch/remote-consultation/RemoteConsultationView.vue'),
            meta: { title: '远程会诊', topNav: 'emergency', icon: 'MapLocation' },
          },
          {
            path: 'grassroots',
            name: 'consultations-grassroots',
            component: () =>
              import('@/features/county-critical-care/grassroots-consultation/GrassrootsConsultationView.vue'),
            meta: { title: '基层会诊', topNav: 'critical', icon: 'FirstAidKit' },
          },
          {
            path: 'grassroots/:id/room',
            name: 'grassroots-consultation-room',
            component: () =>
              import('@/features/emergency-dispatch/remote-consultation/ConsultationRoomView.vue'),
            meta: { title: '会诊界面', topNav: 'critical', icon: 'FirstAidKit' },
          },
          {
            path: 'create',
            name: 'consultations-create',
            component: () =>
              import('@/features/emergency-dispatch/remote-consultation/ConsultationCreateView.vue'),
            meta: { title: '发起会诊', topNav: 'emergency', icon: 'MapLocation' },
          },
          {
            path: ':id/room',
            name: 'consultation-room',
            component: () =>
              import('@/features/emergency-dispatch/remote-consultation/ConsultationRoomView.vue'),
            meta: { title: '会诊界面', topNav: 'emergency', icon: 'MapLocation' },
          },
        ],
      },
      // 交班中心
      {
        path: 'handover',
        component: () => import('@/app/layouts/RouteGroup.vue'),
        meta: { title: '交班中心', topNav: 'handover', icon: 'Notebook' },
        children: [
          {
            path: '',
            name: 'handover',
            component: () =>
              import('@/features/handover-center/workbench/HandoverWorkbenchView.vue'),
            meta: { title: '交班工作台', topNav: 'handover', icon: 'Notebook' },
          },
          {
            path: 'board',
            name: 'handover-board',
            component: () =>
              import('@/features/handover-center/patient-ledger/PatientLedgerView.vue'),
            meta: { title: '患者台账', topNav: 'handover', icon: 'Notebook' },
          },
          {
            path: 'shift/:sheetId',
            name: 'handover-shift',
            component: () => import('@/features/handover-center/shift-report/ShiftReportView.vue'),
            meta: {
              title: '交班填报',
              topNav: 'handover',
              icon: 'Notebook',
              back: { name: 'handover' },
              backLabel: '返回交班工作台',
            },
          },
          {
            path: 'special/:patientId',
            name: 'handover-special',
            component: () =>
              import('@/features/handover-center/special-patient/SpecialPatientView.vue'),
            meta: {
              title: '特殊患者',
              topNav: 'handover',
              icon: 'Notebook',
              back: { name: 'handover-board' },
              backLabel: '返回患者台账',
            },
          },
          {
            path: 'export',
            name: 'handover-export',
            component: () =>
              import('@/features/handover-center/export-center/ExportCenterView.vue'),
            meta: { title: '交班本导出', topNav: 'handover', icon: 'Notebook' },
          },
          {
            path: 'duty-queues',
            name: 'handover-duty-queues',
            component: () =>
              import('@/features/handover-center/duty-queues/DutyQueueManagementView.vue'),
            meta: { title: '值班队列', topNav: 'handover', icon: 'Notebook' },
          },
          {
            path: 'settings',
            name: 'handover-settings',
            component: () => import('@/features/handover-center/settings/HandoverSettingsView.vue'),
            meta: { title: '交班设置', topNav: 'handover', icon: 'Notebook' },
          },
        ],
      },
      // 院内早期预警
      {
        path: 'warning',
        component: () => import('@/app/layouts/RouteGroup.vue'),
        meta: { title: '院内早期预警', topNav: 'warning', icon: 'Bell' },
        children: [
          {
            path: '',
            name: 'warning',
            component: () =>
              import('@/features/hospital-warning/warning-overview/WarningOverviewView.vue'),
            meta: { title: '预警总览', topNav: 'warning', icon: 'Bell' },
          },
          {
            path: 'records',
            name: 'warning-records',
            component: () =>
              import('@/features/hospital-warning/warning-records/WarningRecordsView.vue'),
            meta: { title: '预警记录', topNav: 'warning', icon: 'Bell' },
          },
          {
            path: 'departments',
            name: 'warning-departments',
            component: () =>
              import('@/features/hospital-warning/department-monitor/DepartmentMonitorView.vue'),
            meta: { title: '科室监控', topNav: 'warning', icon: 'Bell' },
          },
          {
            path: 'departments/camera/:cameraId',
            name: 'warning-camera-monitor',
            component: () =>
              import('@/features/hospital-warning/department-monitor/CameraMonitorView.vue'),
            meta: { title: '视频监控', topNav: 'warning', icon: 'Bell' },
          },
          {
            path: 'focus-patients',
            name: 'patients-focus',
            component: () =>
              import('@/features/hospital-warning/focus-patients/FocusPatientsView.vue'),
            meta: { title: '重点关注', topNav: 'warning', icon: 'Bell' },
          },
          {
            path: 'messages',
            name: 'messages',
            component: () =>
              import('@/features/hospital-warning/message-center/MessageCenterView.vue'),
            meta: { title: '消息中心', topNav: 'warning', icon: 'Bell' },
          },
        ],
      },
      // 县域智慧重症
      {
        path: 'critical',
        component: () => import('@/app/layouts/RouteGroup.vue'),
        meta: { title: '县域智慧重症', topNav: 'critical', icon: 'FirstAidKit' },
        children: [
          {
            path: '',
            name: 'critical',
            component: () =>
              import('@/features/county-critical-care/critical-care/CriticalCareView.vue'),
            meta: { title: '重症监护', topNav: 'critical', icon: 'FirstAidKit' },
          },
          {
            path: 'grassroots-monitor',
            name: 'critical-grassroots',
            component: () =>
              import('@/features/county-critical-care/grassroots-monitor/GrassrootsMonitorView.vue'),
            meta: { title: '基层远程监护', topNav: 'critical', icon: 'FirstAidKit' },
          },
          {
            path: 'grassroots-monitor/bed-monitor/:feedId',
            name: 'critical-grassroots-bed-monitor',
            component: () =>
              import('@/features/county-critical-care/grassroots-monitor/GrassrootsBedMonitorView.vue'),
            meta: { title: '床位监护', topNav: 'critical', icon: 'FirstAidKit' },
          },
          {
            path: 'grassroots-monitor/archive/:feedId',
            name: 'critical-grassroots-archive',
            component: () =>
              import('@/features/county-critical-care/grassroots-monitor/GrassrootsArchiveView.vue'),
            meta: { title: '患者档案', topNav: 'critical', icon: 'FirstAidKit' },
          },
        ],
      },
      {
        path: 'transfers',
        name: 'transfers',
        component: () =>
          import('@/features/county-critical-care/hospital-transfer/HospitalTransferView.vue'),
        meta: { title: '医院转诊', topNav: 'critical', icon: 'FirstAidKit' },
      },
      {
        path: 'transfers/:id',
        name: 'transfer-detail',
        component: () =>
          import('@/features/county-critical-care/hospital-transfer/TransferDetailView.vue'),
        meta: { title: '转诊详情', topNav: 'critical', hideInNav: true },
      },
      {
        path: 'beds',
        name: 'beds',
        component: () => import('@/features/county-critical-care/bed-overview/BedOverviewView.vue'),
        meta: { title: '床位全景', topNav: 'critical', icon: 'FirstAidKit' },
      },
      {
        path: 'devices',
        name: 'devices',
        component: () =>
          import('@/features/county-critical-care/bedside-devices/BedsideDevicesView.vue'),
        meta: { title: '床旁设备', topNav: 'critical', icon: 'FirstAidKit' },
      },
      {
        path: 'centers',
        name: 'centers',
        component: () => import('@/features/county-critical-care/five-centers/FiveCentersView.vue'),
        meta: { title: '五大中心', topNav: 'centers', icon: 'FirstAidKit' },
      },
      {
        path: 'organizations',
        name: 'organizations',
        component: () =>
          import('@/features/county-critical-care/organizations/OrganizationsView.vue'),
        meta: { title: '协作机构', topNav: 'critical', icon: 'FirstAidKit' },
      },
      // 智能医疗质控
      {
        path: 'medical-quality',
        component: () => import('@/app/layouts/RouteGroup.vue'),
        meta: { title: '智能医疗质控', topNav: 'quality', icon: 'DataAnalysis' },
        children: [
          {
            path: '',
            name: 'quality',
            component: () =>
              import('@/features/medical-quality/quality-board/QualityBoardView.vue'),
            meta: { title: '质控整改看板', topNav: 'quality', icon: 'DataAnalysis' },
          },
          {
            path: 'reports',
            name: 'quality-reports',
            component: () =>
              import('@/features/medical-quality/quality-statistics/QualityStatisticsView.vue'),
            meta: { title: '业务统计', topNav: 'quality', icon: 'DataAnalysis' },
          },
          {
            path: 'standards',
            name: 'quality-standards',
            component: () =>
              import('@/features/medical-quality/quality-standards/QualityStandardsView.vue'),
            meta: { title: '质控标准管理', topNav: 'quality', icon: 'DataAnalysis' },
          },
          {
            path: 'rules',
            name: 'quality-rules',
            component: () =>
              import('@/features/medical-quality/quality-rules/QualityRulesView.vue'),
            meta: { title: '质控规则管理', topNav: 'quality', icon: 'DataAnalysis' },
          },
        ],
      },
      // 基层医声 Dr.
      {
        path: 'dr',
        name: 'dr-videos',
        component: () => import('@/features/grassroots-dr/video-showcase/VideoShowcaseView.vue'),
        meta: { title: '视频展示', topNav: 'dr', icon: 'VideoCamera' },
      },
      // 系统配置
      {
        path: 'config',
        component: () => import('@/app/layouts/RouteGroup.vue'),
        meta: { title: '系统配置', topNav: 'config', icon: 'Setting' },
        children: [
          {
            path: 'departments',
            name: 'config-departments',
            component: () =>
              import('@/features/system-config/department-management/DepartmentManagementView.vue'),
            meta: { title: '科室管理', topNav: 'config', icon: 'Setting' },
          },
          {
            path: 'users',
            name: 'config-users',
            component: () =>
              import('@/features/system-config/user-management/UserManagementView.vue'),
            meta: { title: '用户管理', topNav: 'config', icon: 'Setting' },
          },
          {
            path: 'experts',
            name: 'config-experts',
            component: () =>
              import('@/features/system-config/expert-management/ExpertManagementView.vue'),
            meta: { title: '专家管理', topNav: 'config', icon: 'Setting' },
          },
          {
            path: 'roles',
            name: 'config-roles',
            component: () =>
              import('@/features/system-config/role-permission/RolePermissionView.vue'),
            meta: { title: '角色权限', topNav: 'config', icon: 'Setting' },
          },
          {
            path: 'integration',
            name: 'config-integration',
            component: () =>
              import('@/features/system-config/external-systems/ExternalSystemsView.vue'),
            meta: { title: '外部系统接入', topNav: 'config', icon: 'Setting' },
          },
          {
            path: 'audit',
            name: 'config-audit',
            component: () => import('@/features/system-config/audit-log/AuditLogView.vue'),
            meta: { title: '操作审计日志', topNav: 'config', icon: 'Setting' },
          },
          {
            path: 'videos',
            name: 'config-videos',
            component: () =>
              import('@/features/system-config/video-management/VideoManagementView.vue'),
            meta: { title: '视频管理', topNav: 'config', icon: 'Setting' },
          },
        ],
      },
      // 框架示例页
      {
        path: 'examples/table',
        name: 'example-table',
        component: () => import('@/features/example-table/ExampleTableView.vue'),
        meta: { title: '列表示例', permission: 'example:view' },
      },
      {
        path: 'forbidden',
        name: 'forbidden',
        component: () => import('@/features/exception/ForbiddenView.vue'),
        meta: { title: '无权限' },
      },
    ],
  },
  // 监控大屏（独立全屏页，无布局）
  {
    path: '/gis-map',
    name: 'gis-map',
    component: () => import('@/features/gis-map/GisMapView.vue'),
    meta: { title: '监控大屏' },
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/features/exception/NotFoundView.vue'),
    meta: { public: true, title: '页面不存在' },
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
})

router.beforeEach((to) => {
  const userStore = useUserStore()
  const navItem = findNavItem(to.path, to.query)
  const metaTitle = typeof to.meta.title === 'string' ? to.meta.title : ''
  const title = metaTitle || navItem?.label || ''
  document.title = title ? `${title} · ${APP_DOCUMENT_TITLE}` : APP_DOCUMENT_TITLE

  if (to.meta.public) {
    return true
  }

  if (!userStore.token) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  const permission = to.meta.permission
  if (typeof permission === 'string') {
    const permissionStore = usePermissionStore()
    if (permissionStore.loaded && !permissionStore.has(permission)) {
      return { name: 'forbidden' }
    }
  }

  return true
})

export default router
