<script setup lang="ts">
import type { UserRow } from '@/shared/api/user-management-api'
import { computed } from 'vue'
import { ROLE_META } from '@/features/system-config/user-management/constants/user-role'
import { formatDate } from '@/utils/format-date'

const props = defineProps<{
  modelValue: boolean
  row: UserRow | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const info = computed(() => {
  const row = props.row
  if (!row) {
    return null
  }
  const role = ROLE_META[row.role]
  return {
    username: row.username,
    name: row.name,
    phone: row.phone,
    role: role?.label ?? row.role,
    dept: row.dept,
    status: row.status === 1 ? '启用' : '禁用',
    createdAt: formatDate(row.createdAt, 'YYYY-MM-DD HH:mm'),
    lastLoginAt: row.lastLoginAt ? formatDate(row.lastLoginAt, 'YYYY-MM-DD HH:mm') : '—',
  }
})
</script>

<template>
  <el-drawer v-model="visible" title="用户详情" size="420px">
    <el-descriptions v-if="info" :column="1" border>
      <el-descriptions-item label="登录账号">{{ info.username }}</el-descriptions-item>
      <el-descriptions-item label="姓名">{{ info.name }}</el-descriptions-item>
      <el-descriptions-item label="手机号">{{ info.phone }}</el-descriptions-item>
      <el-descriptions-item label="角色">{{ info.role }}</el-descriptions-item>
      <el-descriptions-item label="科室">{{ info.dept }}</el-descriptions-item>
      <el-descriptions-item label="状态">{{ info.status }}</el-descriptions-item>
      <el-descriptions-item label="创建时间">{{ info.createdAt }}</el-descriptions-item>
      <el-descriptions-item label="最近登录">{{ info.lastLoginAt }}</el-descriptions-item>
    </el-descriptions>
    <el-empty v-else description="暂无详情" />
  </el-drawer>
</template>
