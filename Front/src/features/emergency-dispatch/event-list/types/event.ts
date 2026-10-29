export type EventStatus = 'ongoing' | 'finished'

export type TriageLevel = 'I' | 'II' | 'III'

export type EventStage = 'created' | 'on_scene' | 'transferring' | 'arrived'

export type RiskLevel = 'high' | 'medium' | 'low'

export interface EventRow {
  id: number
  eventNo: string
  status: EventStatus
  chiefComplaint: string
  provisionalDiagnosis: string | null
  address: string
  organizationName: string
  triageLevel: TriageLevel
  stage: EventStage
  riskLevel: RiskLevel
  occurredAt: string
  expectedArrivalAt: string | null
  patientName: string | null
  patientNo: string | null
}
