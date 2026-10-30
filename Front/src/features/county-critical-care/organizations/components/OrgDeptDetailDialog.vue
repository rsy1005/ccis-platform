<script setup lang="ts">
import type { OrgDepartment } from '@/shared/api/organizations-api'
import { computed, ref, watch } from 'vue'
import { DEPARTMENT_STATUS_META } from '@/features/county-critical-care/organizations/constants/org-options'
import { fetchDepartmentDetail } from '@/shared/api/organizations-api'

const props = defineProps<{
  modelValue: boolean
  departmentId: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const loading = ref(false)
const detail = ref<OrgDepartment | null>(null)

watch(
  () => props.modelValue,
  async (opened) => {
    if (!opened) {
      return
    }
    detail.value = null
    loading.value = true
    try {
      detail.value = await fetchDepartmentDetail(props.departmentId)
    } finally {
      loading.value = false
    }
  },
)
</script>

<template>
  <el-dialog v-model="visible" title="科室详情" width="600px">
    <div v-loading="loading" class="org-dept-detail-dialog">
      <el-descriptions v-if="detail" :column="2" border>
        <el-descriptions-item label="科室名称" :span="2">
          {{ detail.name }}
        </el-descriptions-item>
        <el-descriptions-item label="科主任">{{ detail.chief }}</el-descriptions-item>
        <el-descriptions-item label="医护人数">{{ detail.memberCount }} 人</el-descriptions-item>
        <el-descriptions-item label="科室资质">
          {{ detail.qualification || '已设科室' }}
        </el-descriptions-item>
        <el-descriptions-item label="科室状态">
          <el-tag
            size="small"
            :type="DEPARTMENT_STATUS_META[detail.status].tag"
            disable-transitions
          >
            {{ DEPARTMENT_STATUS_META[detail.status].label }}
          </el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="建档时间">{{ detail.createdAt }}</el-descriptions-item>
        <el-descriptions-item label="科室备注">
          {{ detail.remark || '—' }}
        </el-descriptions-item>
      </el-descriptions>

      <el-empty v-else-if="!loading" description="科室详情加载失败" :image-size="60" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.org-dept-detail-dialog {
  min-height: 150px;
}
</style>
