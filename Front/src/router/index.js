import { createRouter, createWebHistory } from 'vue-router'

const routes = [
  // 登录页路由
  {
    path: '/login',
    component: () => import('@/views/LoginView/LoginView.vue'),
    meta: { title: '登录' },
  },
  // 主应用路由
  {
    path: '/',
    component: () => import('@/layouts/MainLayout.vue'),
    redirect: '/login', // 默认重定向到登录页
    children: [
      // 智慧急救调度
      {
        path: 'emergency',
        meta: { title: '智慧急救调度', topNav: 'emergency', icon: 'FirstAidKit' },
        redirect: '/emergency/realtime-dispatch',
        children: [
          {
            path: 'realtime-dispatch',
            component: () => import('@/views/emergency/realtimeDispatch/RealtimeDispatch.vue'),
            meta: { title: '实时出警', topNav: 'emergency', icon: 'Bell' },
          },
          {
            path: 'dispatch-list',
            component: () => import('@/views/emergency/dispatchList/DispatchList.vue'),
            meta: { title: '出警列表', topNav: 'emergency', icon: 'List' },
          },
          {
            path: 'incident-list',
            component: () => import('@/views/emergency/incidentList/IncidentList.vue'),
            meta: { title: '事件列表', topNav: 'emergency', icon: 'Tickets' },
          },
          {
            path: 'patient-list',
            component: () => import('@/views/emergency/patientList/PatientList.vue'),
            meta: { title: '患者列表', topNav: 'emergency', icon: 'User' },
          },
          {
            path: 'patient-register',
            component: () => import('@/views/emergency/patientRegister/PatientRegister.vue'),
            meta: { title: '患者登记', topNav: 'emergency', icon: 'EditPen' },
          },
          {
            path: 'teleconsultation',
            component: () => import('@/views/emergency/teleconsultation/Teleconsultation.vue'),
            meta: { title: '远程会诊', topNav: 'emergency', icon: 'VideoCamera' },
          },
        ],
      },
      // 院内早期预警
      {
        path: 'early-warning',
        meta: { title: '院内早期预警', topNav: 'earlyWarning', icon: 'Warning' },
        redirect: '/early-warning/overview',
        children: [
          {
            path: 'overview',
            component: () => import('@/views/earlyWarning/warningOverview/WarningOverview.vue'),
            meta: { title: '预警总览', topNav: 'earlyWarning', icon: 'DataBoard' },
          },
          {
            path: 'department-monitor',
            component: () => import('@/views/earlyWarning/departmentMonitor/DepartmentMonitor.vue'),
            meta: { title: '科室监控', topNav: 'earlyWarning', icon: 'Monitor' },
          },
          {
            path: 'focus-patients',
            component: () => import('@/views/earlyWarning/focusPatients/FocusPatients.vue'),
            meta: { title: '重点关注', topNav: 'earlyWarning', icon: 'Star' },
          },
          {
            path: 'notification',
            component: () =>
              import('@/views/earlyWarning/warningNotification/WarningNotification.vue'),
            meta: { title: '预警通知', topNav: 'earlyWarning', icon: 'BellFilled' },
          },
        ],
      },
      // 县域智慧重症
      {
        path: 'county-critical-care',
        meta: { title: '县域智慧重症', topNav: 'countyCriticalCare', icon: 'OfficeBuilding' },
        redirect: '/county-critical-care/hospital-transfer',
        children: [
          {
            path: 'hospital-transfer',
            component: () => import('@/views/countyCriticalCare/hospitalTransfer/HospitalTransfer.vue'),
            meta: { title: '医院转诊', topNav: 'countyCriticalCare', icon: 'Switch' },
          },
          {
            path: 'intensive-care',
            component: () => import('@/views/countyCriticalCare/intensiveCare/IntensiveCare.vue'),
            meta: { title: '重症监护', topNav: 'countyCriticalCare', icon: 'FirstAidKit' },
          },
          {
            path: 'bed-panorama',
            component: () => import('@/views/countyCriticalCare/bedPanorama/BedPanorama.vue'),
            meta: { title: '床位全景', topNav: 'countyCriticalCare', icon: 'Grid' },
          },
          {
            path: 'remote-monitoring',
            component: () => import('@/views/countyCriticalCare/remoteMonitoring/RemoteMonitoring.vue'),
            meta: { title: '基层远程监护', topNav: 'countyCriticalCare', icon: 'VideoCamera' },
          },
          {
            path: 'bedside-device',
            component: () => import('@/views/countyCriticalCare/bedsideDevice/BedsideDevice.vue'),
            meta: { title: '床旁设备', topNav: 'countyCriticalCare', icon: 'Cpu' },
          },
          {
            path: 'five-centers',
            component: () => import('@/views/countyCriticalCare/fiveCenters/FiveCenters.vue'),
            meta: { title: '五大中心', topNav: 'countyCriticalCare', icon: 'Connection' },
          },
          {
            path: 'partner-institutions',
            component: () =>
              import('@/views/countyCriticalCare/partnerInstitutions/PartnerInstitutions.vue'),
            meta: { title: '协作机构', topNav: 'countyCriticalCare', icon: 'OfficeBuilding' },
          },
          {
            path: 'primary-consultation',
            component: () =>
              import('@/views/countyCriticalCare/primaryConsultation/PrimaryConsultation.vue'),
            meta: { title: '基层会诊', topNav: 'countyCriticalCare', icon: 'ChatDotRound' },
          },
        ],
      },
      // 智能医疗质控
      {
        path: 'quality-control',
        meta: { title: '智能医疗质控', topNav: 'qualityControl', icon: 'DataAnalysis' },
        redirect: '/quality-control/rectification-board',
        children: [
          {
            path: 'rectification-board',
            component: () =>
              import('@/views/qualityControl/rectificationBoard/RectificationBoard.vue'),
            meta: { title: '质控整改看板', topNav: 'qualityControl', icon: 'DataBoard' },
          },
          {
            path: 'statistics',
            component: () => import('@/views/qualityControl/qualityStatistics/QualityStatistics.vue'),
            meta: { title: '质控统计', topNav: 'qualityControl', icon: 'TrendCharts' },
          },
        ],
      },
      // 基层医声.Dr
      {
        path: 'dr-voice',
        component: () => import('@/views/drVoice/DrVoice.vue'),
        meta: { title: '基层医声.Dr', topNav: 'drVoice', icon: 'Microphone' },
      },
      // 进入大屏
      {
        path: 'screen',
        meta: { title: '进入大屏', topNav: 'screen', icon: 'Monitor' },
        redirect: '/screen/county-overview',
        children: [
          {
            path: 'county-overview',
            component: () => import('@/views/screen/CountyOverview.vue'),
            meta: { title: '县域指挥概览', topNav: 'screen', icon: 'DataBoard', fullscreen: true },
          },
          {
            path: 'gis',
            component: () => import('@/views/screen/GisScreen.vue'),
            meta: { title: 'GIS 大屏', topNav: 'screen', icon: 'MapLocation', fullscreen: true },
          },
        ],
      },
    ],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} - 危急重症救治一体化系统` : '危急重症救治一体化系统'
})

export default router
