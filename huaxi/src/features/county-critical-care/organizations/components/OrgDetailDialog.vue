<script setup lang="ts">
import type { OrgDetail } from '@/shared/api/organizations-api'
import { computed, ref, watch } from 'vue'
import {
  ORG_LEVEL_META,
  ORG_VERIFY_META,
} from '@/features/county-critical-care/organizations/constants/org-options'
import { fetchOrgDetail } from '@/shared/api/organizations-api'

const props = defineProps<{
  modelValue: boolean
  orgId: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const loading = ref(false)
const detail = ref<OrgDetail | null>(null)

watch(
  () => props.modelValue,
  async (opened) => {
    if (!opened) {
      return
    }
    detail.value = null
    loading.value = true
    try {
      detail.value = await fetchOrgDetail(props.orgId)
    } finally {
      loading.value = false
    }
  },
)
</script>

<template>
  <el-dialog v-model="visible" title="机构详情" width="720px">
    <div v-loading="loading" class="org-detail-dialog">
      <el-descriptions v-if="detail" :column="2" border>
        <el-descriptions-item label="机构名称" :span="2">
          {{ detail.name }}
        </el-descriptions-item>
        <el-descriptions-item label="机构编码">{{ detail.code }}</el-descriptions-item>
        <el-descriptions-item label="简称">{{ detail.shortName }}</el-descriptions-item>
        <el-descriptions-item label="机构级别">
          <el-tag size="small" :type="ORG_LEVEL_META[detail.level].tag" disable-transitions>
            {{ ORG_LEVEL_META[detail.level].label }}
          </el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="核实状态">
          <el-tag size="small" :type="ORG_VERIFY_META[detail.verifyStatus].tag" disable-transitions>
            {{ ORG_VERIFY_META[detail.verifyStatus].label }}
          </el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="所在地区" :span="2">
          {{ detail.location }}
        </el-descriptions-item>
        <el-descriptions-item label="详细地址" :span="2">
          {{ detail.address }}
        </el-descriptions-item>
        <el-descriptions-item label="联系人">{{ detail.contactName }}</el-descriptions-item>
        <el-descriptions-item label="联系电话">{{ detail.contactPhone }}</el-descriptions-item>
        <el-descriptions-item label="开放床位">{{ detail.bedCount }} 张</el-descriptions-item>
        <el-descriptions-item label="在线状态">
          {{ detail.online ? '在线' : '离线' }}
        </el-descriptions-item>
        <el-descriptions-item label="建档时间">{{ detail.createdAt }}</el-descriptions-item>
        <el-descriptions-item label="机构说明" :span="2">
          {{ detail.description || '—' }}
        </el-descriptions-item>
      </el-descriptions>

      <el-empty v-else-if="!loading" description="机构详情加载失败" :image-size="60" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.org-detail-dialog {
  min-height: 160px;
}
</style>
