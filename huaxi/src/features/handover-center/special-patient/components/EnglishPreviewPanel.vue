<script setup lang="ts">
import type { EnglishTemplateField } from '@/features/handover-center/constants/special-patient-rules'
import type { LedgerPatient } from '@/features/handover-center/types/handover-patient'
import type { SpecialPatientCard } from '@/features/handover-center/types/special-patient'
import { computed } from 'vue'
import { ENGLISH_TEMPLATE_FIELDS } from '@/features/handover-center/constants/special-patient-rules'

const props = defineProps<{
  card: SpecialPatientCard
  patient: LedgerPatient | null
  unitLabel: string
}>()

interface PreviewRow {
  key: string
  label: string
  value: string
  missing: boolean
}

const GROUPS: { group: EnglishTemplateField['group']; label: string }[] = [
  { group: 'basic', label: 'Basic Information' },
  { group: 'exam', label: 'Special Exams' },
  { group: 'treatment', label: 'Key Treatments' },
  { group: 'concern', label: 'Concerns' },
]

const MISSING = '【缺失】'

const groups = computed(() =>
  GROUPS.map((group) => ({
    ...group,
    rows: ENGLISH_TEMPLATE_FIELDS.filter((field) => field.group === group.group).map(buildRow),
  })),
)

function textRow(
  field: EnglishTemplateField,
  value: string | number | undefined,
  fallback = MISSING,
) {
  const text = value === undefined ? '' : String(value).trim()
  const empty = text === ''
  return {
    key: field.key,
    label: field.label,
    value: empty ? (field.required ? MISSING : fallback) : text,
    missing: field.required && empty,
  }
}

function buildRow(field: EnglishTemplateField): PreviewRow {
  switch (field.key) {
    case 'medicalTeam':
      return textRow(field, props.unitLabel)
    case 'bedNo':
      return textRow(field, props.patient?.bedNo)
    case 'name':
      return textRow(field, props.patient?.name)
    case 'gender': {
      const gender = props.patient
        ? props.patient.gender === 'male'
          ? 'Male'
          : 'Female'
        : undefined
      return textRow(field, gender)
    }
    case 'age':
      return textRow(field, props.patient?.age)
    case 'chiefComplaint':
      return textRow(field, props.card.chiefComplaint)
    case 'vitals': {
      const parts = [
        props.card.vitals.t,
        props.card.vitals.hr,
        props.card.vitals.bp,
        props.card.vitals.rr,
        props.card.vitals.spo2,
      ].map((part) => (part === undefined || part === '' ? '' : String(part)))
      const missing = parts.some((part) => part === '')
      return {
        key: field.key,
        label: field.label,
        value: parts.map((part) => part || MISSING).join(' / '),
        missing,
      }
    }
    case 'diagnoses':
      return numberedRow(field, props.card.diagnoses)
    case 'exams':
      return numberedRow(field, props.card.exams)
    case 'ecmo':
      return textRow(field, props.card.treatment.ecmo, '—')
    case 'respiratorySupport':
      return textRow(field, props.card.treatment.respiratorySupport?.join('、'), '—')
    case 'vasoactive':
      return textRow(field, props.card.treatment.vasoactive, '—')
    case 'antibiotics':
      return textRow(field, props.card.treatment.antibiotics, '—')
    case 'crrt': {
      const mode = props.card.treatment.crrt?.mode || '—'
      const ultrafiltration =
        props.card.treatment.crrt?.ultrafiltration === undefined
          ? '—'
          : `${props.card.treatment.crrt.ultrafiltration} ml/h`
      return {
        key: field.key,
        label: field.label,
        value: `${mode} / ${ultrafiltration}`,
        missing: false,
      }
    }
    case 'otherDrugs':
      return textRow(field, props.card.treatment.otherDrugs, '—')
    case 'concerns':
      return numberedRow(field, props.card.concerns)
    default:
      return textRow(field, '')
  }
}

function numberedRow(field: EnglishTemplateField, list: string[]): PreviewRow {
  const items = list.map((item) => item.trim()).filter(Boolean)
  if (items.length === 0) {
    return {
      key: field.key,
      label: field.label,
      value: field.required ? MISSING : '—',
      missing: field.required,
    }
  }
  return {
    key: field.key,
    label: field.label,
    value: items.map((item, index) => `${index + 1}. ${item}`).join('\n'),
    missing: false,
  }
}
</script>

<template>
  <section class="english-panel">
    <header class="english-panel__head">
      <h2 class="english-panel__title">英文导出预览</h2>
      <span class="english-panel__hint">按院方模板映射</span>
    </header>
    <div v-for="group in groups" :key="group.group" class="english-group">
      <h3 class="english-group__title">{{ group.label }}</h3>
      <table class="english-table">
        <thead>
          <tr>
            <th>Field</th>
            <th>Value</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in group.rows" :key="row.key">
            <td class="english-table__field">{{ row.label }}</td>
            <td
              class="english-table__value"
              :class="{ 'english-table__value--missing': row.missing }"
            >
              {{ row.value }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<style scoped lang="scss">
.english-panel {
  padding: var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.english-panel__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-sm);
  padding-left: 10px;
  margin-bottom: var(--spacing-md);
  border-left: 3px solid var(--color-secondary);
}

.english-panel__title {
  margin: 0;
  font-size: var(--font-size-lg);
  font-weight: 600;
  color: var(--color-text);
}

.english-panel__hint {
  font-size: var(--font-size-xs);
  color: var(--color-text-placeholder);
}

.english-group {
  margin-bottom: var(--spacing-md);
}

.english-group__title {
  margin: 0 0 6px;
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text-secondary);
}

.english-table {
  width: 100%;
  font-size: var(--font-size-xs);
  border-collapse: collapse;
}

.english-table th,
.english-table td {
  padding: 6px 8px;
  text-align: left;
  vertical-align: top;
  border: 1px solid var(--color-border);
}

.english-table th {
  font-weight: 600;
  color: var(--color-text-secondary);
  background: var(--color-bg-muted);
}

.english-table__field {
  width: 42%;
  color: var(--color-text-secondary);
}

.english-table__value {
  white-space: pre-line;
  color: var(--color-text);
}

.english-table__value--missing {
  font-weight: 600;
  color: var(--color-danger);
}
</style>
