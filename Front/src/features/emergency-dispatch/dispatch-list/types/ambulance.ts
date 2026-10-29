export type AmbulanceStatus = 'standby' | 'dispatched' | 'on_scene' | 'returning'

export interface AmbulanceRow {
  id: number
  plateNo: string
  vehicleCode: string
  status: AmbulanceStatus
  organizationName: string
  hospitalName: string
  crewNames: string[]
  taskNo: string | null
}
