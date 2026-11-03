import type {
  ExportFilter,
  ExportTask,
  TemplateCheckIssue,
  TemplateCheckResult,
  UnitSummaryRow,
} from '@/features/handover-center/types/handover-export'
import type {
  LedgerPatient,
  PatientHandoverRecord,
  PatientTag,
  PendingAdmitAction,
  UnitStats,
  WorkbenchHighlight,
} from '@/features/handover-center/types/handover-patient'
import type { HandoverSettings } from '@/features/handover-center/types/handover-settings'
import type {
  HandoverSheet,
  HandoverTodo,
  SectionValue,
  SheetActionResult,
  ShiftMatrixRow,
} from '@/features/handover-center/types/handover-sheet'
import type {
  HandoverUnit,
  ShiftCode,
  ShiftWindow,
} from '@/features/handover-center/types/handover-unit'
import type {
  SpecialCandidate,
  SpecialPatientCard,
} from '@/features/handover-center/types/special-patient'
import type { AdmitInput, ImportPatientRow, PatientEventInput } from '@/mocks/handover-mock'
import {
  findLedgerPatientByEmergencyId,
  HANDOVER_BUSINESS_DATE,
  mockAddPatientEvent,
  mockAdmitFromEmergency,
  mockBatchSpecialPatients,
  mockCheckTemplate,
  mockCreateExport,
  mockEnsureSheet,
  mockExportTasks,
  mockGenerateNarrative,
  mockGenerateSheetDraft,
  mockHandoverSettings,
  mockHandoverSheet,
  mockHandoverTodos,
  mockImportPatients,
  mockLedgerPatient,
  mockLedgerPatients,
  mockLedgerStats,
  mockLockSheet,
  mockPatientHandoverRecords,
  mockPendingAdmitAction,
  mockPendingAdmits,
  mockReceiveSheet,
  mockRejectSheet,
  mockRestoreAutoValue,
  mockReviewSheet,
  mockSaveHandoverSettings,
  mockSaveSheetSections,
  mockSaveSpecialCard,
  mockShiftMatrix,
  mockSpecialCandidates,
  mockSpecialCard,
  mockSubmitSheet,
  mockUnitSummary,
  mockWorkbenchHighlights,
} from '@/mocks/handover-mock'

export type {
  AdmitInput,
  ExportFilter,
  ExportTask,
  HandoverSettings,
  HandoverSheet,
  HandoverTodo,
  ImportPatientRow,
  LedgerPatient,
  PatientEventInput,
  PatientHandoverRecord,
  PatientTag,
  PendingAdmitAction,
  SectionValue,
  ShiftMatrixRow,
  SpecialCandidate,
  SpecialPatientCard,
  TemplateCheckIssue,
  TemplateCheckResult,
  UnitStats,
  UnitSummaryRow,
  WorkbenchHighlight,
}

export const handoverBusinessDate = HANDOVER_BUSINESS_DATE

export const fetchShiftMatrix = (businessDate: string): Promise<ShiftMatrixRow[]> =>
  mockShiftMatrix(businessDate)

export const fetchHandoverTodos = (businessDate: string): Promise<HandoverTodo[]> =>
  mockHandoverTodos(businessDate)

export const fetchHandoverSheet = (id: string): Promise<HandoverSheet> => mockHandoverSheet(id)

export const generateSheetDraft = (id: string): Promise<HandoverSheet> => mockGenerateSheetDraft(id)

export const saveSheetSections = (
  id: string,
  sections: Record<string, SectionValue>,
  signature?: { role: 'doctor' | 'nurse'; name: string },
): Promise<HandoverSheet> => mockSaveSheetSections(id, sections, signature)

export const restoreAutoValue = (
  id: string,
  sectionKey: string,
  fieldId: string,
): Promise<HandoverSheet> => mockRestoreAutoValue(id, sectionKey, fieldId)

export const submitSheet = (id: string): Promise<SheetActionResult> => mockSubmitSheet(id)
export const reviewSheet = (id: string): Promise<SheetActionResult> => mockReviewSheet(id)
export const receiveSheet = (id: string): Promise<SheetActionResult> => mockReceiveSheet(id)
export const rejectSheet = (id: string, reason: string): Promise<SheetActionResult> =>
  mockRejectSheet(id, reason)
export const lockSheet = (id: string): Promise<SheetActionResult> => mockLockSheet(id)

export const fetchLedgerPatients = (
  unit: HandoverUnit,
  businessDate?: string,
  shiftCode?: ShiftCode,
): Promise<LedgerPatient[]> => mockLedgerPatients(unit, businessDate, shiftCode)

export const fetchLedgerStats = (
  unit: HandoverUnit,
  businessDate: string,
  shiftCode: ShiftCode,
): Promise<UnitStats> => mockLedgerStats(unit, businessDate, shiftCode)

export const admitFromEmergency = (
  input: AdmitInput,
  unit: HandoverUnit,
  source: string,
  zone?: string,
): Promise<LedgerPatient> => mockAdmitFromEmergency(input, unit, source, zone)

export const addPatientEvent = (
  patientId: string,
  input: PatientEventInput,
): Promise<LedgerPatient> => mockAddPatientEvent(patientId, input)

export const importPatients = (
  rows: ImportPatientRow[],
  unit: HandoverUnit,
): Promise<{ imported: number; errors: string[] }> => mockImportPatients(rows, unit)

export const fetchSpecialCandidates = (unit: HandoverUnit): Promise<SpecialCandidate[]> =>
  mockSpecialCandidates(unit)

export const fetchSpecialCard = (patientId: string): Promise<SpecialPatientCard> =>
  mockSpecialCard(patientId)

export const saveSpecialCard = (card: SpecialPatientCard): Promise<SpecialPatientCard> =>
  mockSaveSpecialCard(card)

export const generateNarrative = (patientId: string, card: SpecialPatientCard): Promise<string> =>
  mockGenerateNarrative(patientId, card)

export const fetchUnitSummary = (
  unit: HandoverUnit,
  businessDate: string,
): Promise<UnitSummaryRow[]> => mockUnitSummary(unit, businessDate)

export const checkTemplate = (filter: ExportFilter): Promise<TemplateCheckResult> =>
  mockCheckTemplate(filter)

export const createExportTask = (filter: ExportFilter): Promise<ExportTask> =>
  mockCreateExport(filter)

export const fetchExportTasks = (filter?: {
  dateFrom?: string
  dateTo?: string
  units?: HandoverUnit[]
}): Promise<ExportTask[]> => mockExportTasks(filter)

export const fetchWorkbenchHighlights = (businessDate: string): Promise<WorkbenchHighlight[]> =>
  mockWorkbenchHighlights(businessDate)

export const fetchPatientHandoverRecords = (patientId: string): Promise<PatientHandoverRecord[]> =>
  mockPatientHandoverRecords(patientId)

export const pendingAdmitAction = (
  patientId: string,
  action: PendingAdmitAction,
  payload?: {
    unit?: HandoverUnit
    bedNo?: string
    zone?: string
    reason?: string
    source?: string
  },
): Promise<LedgerPatient> => mockPendingAdmitAction(patientId, action, payload)

export const batchSpecialPatients = (
  patientIds: string[],
  unit: HandoverUnit,
  shiftCode?: ShiftCode,
): Promise<{ added: number; sheetId: string }> =>
  mockBatchSpecialPatients(patientIds, unit, shiftCode)

export const fetchHandoverSettings = (): Promise<HandoverSettings> => mockHandoverSettings()

export const saveHandoverSettings = (next: HandoverSettings): Promise<HandoverSettings> =>
  mockSaveHandoverSettings(next)

export const findHandoverPatientByEmergencyId = (patientId: number): LedgerPatient | undefined =>
  findLedgerPatientByEmergencyId(patientId)

export const fetchLedgerPatient = (id: string): Promise<LedgerPatient | null> =>
  mockLedgerPatient(id)

export const fetchPendingAdmits = (unit: HandoverUnit): Promise<LedgerPatient[]> =>
  mockPendingAdmits(unit)

export const ensureSheet = (
  businessDate: string,
  unit: HandoverUnit,
  shiftCode: ShiftCode,
): Promise<HandoverSheet> => mockEnsureSheet(businessDate, unit, shiftCode)

export type { ShiftWindow }
