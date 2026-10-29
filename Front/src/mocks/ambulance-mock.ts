import type { AmbulanceRow } from '@/features/emergency-dispatch/dispatch-list/types/ambulance'
import { mockDelay } from '@/mocks/mock-delay'

/**
 * 救护车列表演示数据。
 * 字段仅用于跑通页面，不能当作正式接口字段。
 */
const ambulanceRows: AmbulanceRow[] = [
  {
    id: 1,
    plateNo: '川K1201',
    vehicleCode: 'AMB-1',
    status: 'dispatched',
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
