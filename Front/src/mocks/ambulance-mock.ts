import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import type { VehicleDevice } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockDelay } from '@/mocks/mock-delay'

/** 演示用：生成“多少分钟前”的 ISO 时间戳，便于构造超时/未超时场景。 */
function minutesAgo(minutes: number) {
  return new Date(Date.now() - minutes * 60000).toISOString()
}

/**
 * 救护车列表演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 * statusSince 演示值：id 2 / 4 / 6 为超时车辆，id 1 正常，id 3 / 5 待命不监控。
 */
const ambulanceRows: AmbulanceRow[] = [
  {
    id: 1,
    plateNo: '川K1201',
    vehicleCode: 'AMB-1',
    status: 'dispatched',
    statusSince: minutesAgo(10),
    organizationName: '威远县人民医院',
    hospitalName: '威远县人民医院',
    crewNames: ['王建国', '陈静'],
    taskNo: 'EVT-20261015-01',
  },
  {
    id: 2,
    plateNo: '川K1202',
    vehicleCode: 'AMB-2',
    status: 'on_scene',
    statusSince: minutesAgo(70),
    organizationName: '威远县人民医院',
    hospitalName: '威远县人民医院',
    crewNames: ['张伟', '李娜'],
    taskNo: 'EVT-20261015-02',
  },
  {
    id: 3,
    plateNo: '川K1203',
    vehicleCode: 'AMB-3',
    status: 'standby',
    statusSince: minutesAgo(5),
    organizationName: '连界镇中心卫生院',
    hospitalName: '连界镇中心卫生院',
    crewNames: ['李明', '王芳'],
    taskNo: null,
  },
  {
    id: 4,
    plateNo: '川K1204',
    vehicleCode: 'AMB-4',
    status: 'returning',
    statusSince: minutesAgo(50),
    organizationName: '新场镇卫生院',
    hospitalName: '新场镇卫生院',
    crewNames: ['何医生', '杨护士'],
    taskNo: 'EVT-20261015-04',
  },
  {
    id: 5,
    plateNo: '川K1205',
    vehicleCode: 'AMB-5',
    status: 'standby',
    statusSince: minutesAgo(20),
    organizationName: '四川大学华西医院',
    hospitalName: '四川大学华西医院',
    crewNames: ['刘敏', '赵敏'],
    taskNo: null,
  },
  {
    id: 6,
    plateNo: '川K1206',
    vehicleCode: 'AMB-6',
    status: 'dispatched',
    statusSince: minutesAgo(40),
    organizationName: '内江市第一人民医院',
    hospitalName: '内江市第一人民医院',
    crewNames: ['孙丽', '罗护士'],
    taskNo: 'EVT-20261015-05',
  },
]

export async function mockAmbulanceList() {
  await mockDelay(300)
  return ambulanceRows.map((row) => ({ ...row, crewNames: [...row.crewNames] }))
}

/** 车辆详情（列表/详情分离：详情独立请求）。 */
export async function mockAmbulanceDetail(id: number): Promise<AmbulanceRow> {
  await mockDelay(200)
  const row = ambulanceRows.find((item) => item.id === id)
  if (!row) {
    throw new Error('车辆不存在或已被移除。')
  }
  return { ...row, crewNames: [...row.crewNames] }
}

/** 车载设备列表 · GET /vehicles/{id}/devices */
export async function mockFetchVehicleDevices(vehicleId: number): Promise<VehicleDevice[]> {
  await mockDelay(200)
  void vehicleId
  const now = new Date().toISOString()
  return [
    {
      id: '72001',
      deviceCode: 'DEV-PTZ-3101',
      name: '云台摄像头',
      type: 'CAMERA_PTZ',
      online: true,
      streamUrl: null,
      streamExpireAt: null,
      lastOnlineAt: now,
      syncStatus: 'OK',
    },
    {
      id: '72002',
      deviceCode: 'DEV-IP-3101',
      name: '网络摄像头',
      type: 'CAMERA_IP',
      online: false,
      streamUrl: null,
      streamExpireAt: null,
      lastOnlineAt: now,
      syncStatus: 'OK',
    },
    {
      id: '72003',
      deviceCode: 'DEV-TERM-3101',
      name: '终端摄像头',
      type: 'CAMERA_TERMINAL',
      online: true,
      streamUrl: null,
      streamExpireAt: null,
      lastOnlineAt: now,
      syncStatus: 'OK',
    },
    {
      id: '72004',
      deviceCode: 'DEV-COMM-3101',
      name: '通信模组',
      type: 'COMM_MODULE',
      online: true,
      streamUrl: null,
      streamExpireAt: null,
      lastOnlineAt: now,
      syncStatus: 'OK',
    },
  ]
}
