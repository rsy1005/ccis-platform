import type { ExportTemplate } from '@/features/handover-center/types/handover-export'

export const EXPORT_TEMPLATES: ExportTemplate[] = [
  {
    id: 'rescue-daily',
    label: '抢救区工作量表',
    description: '抢救区三班 + 24h 汇总',
    columns: ['项目', '早班', '中班', '夜班', '24h 合计'],
    units: ['RESCUE'],
  },
  {
    id: 'observe-daily',
    label: '观察区工作量表',
    description: '观察区 A/D/E 三组三班汇总',
    columns: ['项目', 'A 组', 'D 组', 'E 组', '合计'],
    units: ['OBSERVE'],
  },
  {
    id: 'fever-daily',
    label: '发热单元工作量表',
    description: '子区 + 班次 + 24h 列',
    columns: ['项目', '发热门诊', '三观', '四观', '24h 合计'],
    units: ['FEVER'],
  },
  {
    id: 'eicu-daily',
    label: 'EICU 工作量表',
    description: 'EICU 三班 + 危重技术',
    columns: ['项目', '早班', '中班', '夜班', '24h 合计'],
    units: ['EICU'],
  },
  {
    id: 'special-en',
    label: '特殊患者英文交班表',
    description: '四段卡字段，英文 Excel',
    columns: ['Medical Team', 'BED No.', 'Name', 'Diagnoses', 'Exams', 'Treatment'],
    units: ['RESCUE', 'OBSERVE', 'FEVER', 'EICU'],
  },
]
