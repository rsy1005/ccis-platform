<!-- 通用组件 专家详情弹窗 · 打开时调用详情接口刷新（GET /experts/{id}），列表行仅作兜底展示 -->
<script setup lang="ts">
import type { ExpertRow } from '@/shared/api/expert-management-api'
import { computed, ref, watch } from 'vue'
import { EXPERT_TITLE_META } from '@/features/system-config/expert-management/constants/expert-title'
import { EXPERT_WORK_STATUS_META } from '@/features/system-config/expert-management/constants/expert-work-status'
import { fetchExpertDetail } from '@/shared/api/expert-management-api'
import { formatDate } from '@/utils/format-date'
import { showActionError } from '@/utils/request'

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

const loading = ref(false)
/** 详情接口返回的最新数据；加载失败或未返回时回退展示列表行 */
const detail = ref<ExpertRow | null>(null)

/** GET /experts/{id}，详情独立于列表请求，保证数据最新。 */
async function loadDetail() {
  if (!props.row) {
    return
  }
  loading.value = true
  try {
    detail.value = await fetchExpertDetail(props.row.id)
  } catch (error) {
    detail.value = null
    showActionError(error)
  } finally {
    loading.value = false
  }
}

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    detail.value = null
    void loadDetail()
  },
)

const displayed = computed(() => detail.value ?? props.row)

const titleText = computed(() => {
  const row = displayed.value
  if (!row) {
    return ''
  }
  return EXPERT_TITLE_META[row.title]?.label ?? row.title
})

const workStatusText = computed(() => {
  const row = displayed.value
  if (!row) {
    return ''
  }
  return EXPERT_WORK_STATUS_META[row.workStatus].label
})

const regionText = computed(() => {
  const row = displayed.value
  if (!row) {
    return ''
  }
  return [row.province, row.city, row.district].filter(Boolean).join(' / ')
})

const accountEnabledText = computed(() => {
  const account = displayed.value?.account
  if (!account) {
    return '未开通'
  }
  return account.enabled ? '已启用' : '已禁用'
})
</script>

<template>
  <el-dialog v-model="visible" title="专家详情" width="560px">
    <div v-loading="loading">
      <el-descriptions v-if="displayed" :column="2" border>
        <el-descriptions-item label="姓名">{{ displayed.name }}</el-descriptions-item>
        <el-descriptions-item label="手机号">{{ displayed.phone }}</el-descriptions-item>
        <el-descriptions-item label="职称">{{ titleText }}</el-descriptions-item>
        <el-descriptions-item label="科室">{{ displayed.dept || '—' }}</el-descriptions-item>
        <el-descriptions-item label="所属机构">{{ displayed.hospital || '—' }}</el-descriptions-item>
        <el-descriptions-item label="省市区">{{ regionText || '—' }}</el-descriptions-item>
        <el-descriptions-item label="国籍">{{ displayed.nationality || '—' }}</el-descriptions-item>
        <el-descriptions-item label="邮箱">{{ displayed.email || '—' }}</el-descriptions-item>
        <el-descriptions-item label="在册状态">
          {{ displayed.status === 1 ? '在册' : '停用' }}
        </el-descriptions-item>
        <el-descriptions-item label="工作状态">{{ workStatusText }}</el-descriptions-item>
        <el-descriptions-item label="创建时间">
          {{ formatDate(displayed.createdAt, 'YYYY-MM-DD HH:mm') }}
        </el-descriptions-item>
        <el-descriptions-item label="擅长方向" :span="2">
          {{ displayed.specialty || '—' }}
        </el-descriptions-item>
        <el-descriptions-item label="备注" :span="2">
          {{ displayed.remark || '—' }}
        </el-descriptions-item>
        <el-descriptions-item label="登录账号">
          {{ displayed.account?.username ?? '未开通' }}
        </el-descriptions-item>
        <el-descriptions-item label="账号状态">{{ accountEnabledText }}</el-descriptions-item>
        <el-descriptions-item v-if="displayed.account" label="账号开通时间" :span="2">
          {{ formatDate(displayed.account.createdAt, 'YYYY-MM-DD HH:mm') }}
        </el-descriptions-item>
      </el-descriptions>
    </div>
  </el-dialog>
</template>
