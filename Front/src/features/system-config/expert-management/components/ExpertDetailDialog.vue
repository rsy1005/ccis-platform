<!-- 通用组件 专家详情弹窗 · 展示基础档案 + 工作状态 + 关联登录账号信息（只读） -->
<script setup lang="ts">
import type { ExpertRow } from '@/shared/api/expert-management-api'
import { computed } from 'vue'
import { EXPERT_TITLE_META } from '@/features/system-config/expert-management/constants/expert-title'
import { EXPERT_WORK_STATUS_META } from '@/features/system-config/expert-management/constants/expert-work-status'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  modelValue: boolean
  row: ExpertRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const titleText = computed(() => {
  const row = props.row
  if (!row) {
    return ''
  }
  return EXPERT_TITLE_META[row.title]?.label ?? row.title
})

const workStatusText = computed(() => {
  const row = props.row
  if (!row) {
    return ''
  }
  return EXPERT_WORK_STATUS_META[row.workStatus].label
})

const regionText = computed(() => {
  const row = props.row
  if (!row) {
    return ''
  }
  return [row.province, row.city, row.district].filter(Boolean).join(' / ')
})

const accountEnabledText = computed(() => {
  const account = props.row?.account
  if (!account) {
    return '未开通'
  }
  return account.enabled ? '已启用' : '已禁用'
})
</script>

<template>
  <el-dialog v-model="visible" title="专家详情" width="560px">
    <el-descriptions v-if="row" :column="2" border>
      <el-descriptions-item label="姓名">{{ row.name }}</el-descriptions-item>
      <el-descriptions-item label="手机号">{{ row.phone }}</el-descriptions-item>
      <el-descriptions-item label="职称">{{ titleText }}</el-descriptions-item>
      <el-descriptions-item label="科室">{{ row.dept || '—' }}</el-descriptions-item>
      <el-descriptions-item label="所属机构">{{ row.hospital || '—' }}</el-descriptions-item>
      <el-descriptions-item label="省市区">{{ regionText || '—' }}</el-descriptions-item>
      <el-descriptions-item label="国籍">{{ row.nationality || '—' }}</el-descriptions-item>
      <el-descriptions-item label="邮箱">{{ row.email || '—' }}</el-descriptions-item>
      <el-descriptions-item label="在册状态">
        {{ row.status === 1 ? '在册' : '停用' }}
      </el-descriptions-item>
      <el-descriptions-item label="工作状态">{{ workStatusText }}</el-descriptions-item>
      <el-descriptions-item label="创建时间">
        {{ formatDate(row.createdAt, 'YYYY-MM-DD HH:mm') }}
      </el-descriptions-item>
      <el-descriptions-item label="擅长方向" :span="2">
        {{ row.specialty || '—' }}
      </el-descriptions-item>
      <el-descriptions-item label="备注" :span="2">
        {{ row.remark || '—' }}
      </el-descriptions-item>
      <el-descriptions-item label="登录账号">
        {{ row.account?.username ?? '未开通' }}
      </el-descriptions-item>
      <el-descriptions-item label="账号状态">{{ accountEnabledText }}</el-descriptions-item>
      <el-descriptions-item v-if="row.account" label="账号开通时间" :span="2">
        {{ formatDate(row.account.createdAt, 'YYYY-MM-DD HH:mm') }}
      </el-descriptions-item>
    </el-descriptions>
  </el-dialog>
</template>
