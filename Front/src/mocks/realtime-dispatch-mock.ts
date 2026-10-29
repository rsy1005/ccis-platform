import type { RealtimeVehicle } from '@/features/emergency-dispatch/realtime-dispatch/types/realtime-dispatch'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 实时出警演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
const realtimeVehicles: RealtimeVehicle[] = [
  {
    id: 1,
    plateNo: '川K1201',
    vehicleCode: 'AMB-1',
    status: 'dispatched',
    taskNo: 'EVT-20261015-01',
    hospitalName: '威远县人民医院',
    crewNames: ['王建国', '陈静'],
    location: { lng: 104.686, lat: 29.535 },
  },
  {
    id: 2,
    plateNo: '川K1202',
    vehicleCode: 'AMB-2',
    status: 'on_scene',
    taskNo: 'EVT-20261015-02',
    hospitalName: '威远县人民医院',
    crewNames: ['张伟', '李娜'],
    location: { lng: 104.721, lat: 29.512 },
  },
  {
    id: 3,
    plateNo: '川K1203',
    vehicleCode: 'AMB-3',
    status: 'standby',
    taskNo: null,
    hospitalName: '连界镇中心卫生院',
    crewNames: ['李明', '王芳'],
    location: null,
  },
  {
    id: 4,
    plateNo: '川K1204',
    vehicleCode: 'AMB-4',
    status: 'returning',
    taskNo: 'EVT-20261015-04',
    hospitalName: '新场镇卫生院',
    crewNames: ['何医生', '杨护士'],
    location: { lng: 104.638, lat: 29.571 },
  },
  {
    id: 5,
    plateNo: '川K1205',
    vehicleCode: 'AMB-5',
    status: 'standby',
    taskNo: null,
    hospitalName: '四川大学华西医院',
    crewNames: ['刘敏', '赵敏'],
    location: null,
  },
  {
    id: 6,
    plateNo: '川K1206',
    vehicleCode: 'AMB-6',
    status: 'dispatched',
    taskNo: 'EVT-20261015-05',
    hospitalName: '内江市第一人民医院',
    crewNames: ['孙丽', '罗护士'],
    location: { lng: 105.041, lat: 29.592 },
  },
]

export async function mockRealtimeVehicleList(): Promise<RealtimeVehicle[]> {
  await mockDelay(300)
  return realtimeVehicles.map((vehicle) => ({
    ...vehicle,
    crewNames: [...vehicle.crewNames],
    location: vehicle.location ? { ...vehicle.location } : null,
  }))
}
