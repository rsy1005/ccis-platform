<script setup lang="ts">
import type { StandardDetail, StandardVersionRecord } from '../types/quality-standard'
import { computed } from 'vue'
import {
  STANDARD_CATEGORY_LABELS,
  STANDARD_DEFAULT_LEVEL_LABELS,
  STANDARD_STATUS_LABELS,
  STANDARD_STATUS_TAG_TYPES,
} from '../constants/quality-standard-options'

interface Props {
  modelValue: boolean
  detail: StandardDetail | null
  loading?: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const standard = computed(() => props.detail?.standard ?? null)
const versions = computed(() => props.detail?.versions ?? [])
</script>

<template>
  <el-dialog v-model="visible" title="标准详情与版本记录" width="760px">
    <div v-loading="loading" class="standard-detail">
      <template v-if="standard">
        <el-descriptions :column="2" border>
          <el-descriptions-item label="标准编码">{{ standard.code }}</el-descriptions-item>
          <el-descriptions-item label="当前版本">
            <el-tag size="small" type="info">{{ standard.versionNo }}</el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="标准名称" :span="2">
            {{ standard.name }}
          </el-descriptions-item>
          <el-descriptions-item label="分类">
            {{ STANDARD_CATEGORY_LABELS[standard.category] }}
          </el-descriptions-item>
          <el-descriptions-item label="适用范围">
            {{ standard.applicableScope }}
          </el-descriptions-item>
          <el-descriptions-item label="状态">
            <el-tag
              size="small"
              :type="STANDARD_STATUS_TAG_TYPES[standard.status]"
              disable-transitions
            >
              {{ STANDARD_STATUS_LABELS[standard.status] }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="目标达标率">
            {{ standard.targetRate }}%
          </el-descriptions-item>
          <el-descriptions-item label="检查项">
            {{ standard.items.length }} 项
          </el-descriptions-item>
          <el-descriptions-item label="默认级别">
            {{ STANDARD_DEFAULT_LEVEL_LABELS[standard.defaultLevel] }}
          </el-descriptions-item>
          <el-descriptions-item label="默认整改期限">
            {{ standard.defaultDueDays }} 天
          </el-descriptions-item>
          <el-descriptions-item label="最近更新">
            {{ standard.updatedAt }} · {{ standard.updatedBy }}
          </el-descriptions-item>
          <el-descriptions-item label="标准说明">
            {{ standard.description || '—' }}
          </el-descriptions-item>
        </el-descriptions>

        <h3 class="detail-title">检查项清单</h3>
        <el-table :data="standard.items" size="small" class="detail-table">
          <el-table-column type="index" label="#" width="48" />
          <el-table-column prop="name" label="检查项" width="170" />
          <el-table-column prop="requirement" label="检查要求" min-width="260" />
        </el-table>

        <h3 class="detail-title">版本记录</h3>
        <el-table :data="versions" size="small" class="detail-table">
          <el-table-column label="版本" width="84">
            <template #default="{ row }: { row: StandardVersionRecord }">
              <el-tag size="small" type="info">{{ row.version }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="updatedAt" label="更新时间" width="140" />
          <el-table-column prop="updatedBy" label="操作人" width="120" />
          <el-table-column prop="itemCount" label="检查项" width="80" align="right" />
          <el-table-column prop="note" label="变更说明" min-width="180" />
        </el-table>

        <p class="detail-hint">
          标准不设满分、权重、阈值判定与评分等级；达标情况按检查项逐项判定。
        </p>
      </template>

      <el-empty v-else-if="!loading" description="请选择要查看的质控标准" :image-size="60" />
    </div>

    <template #footer>
      <el-button @click="visible = false">关闭</el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.standard-detail {
  min-height: 120px;
}

.detail-title {
  margin: 18px 0 10px;
  font-size: var(--font-size-sm);
  font-weight: 600;
}

.detail-table {
  width: 100%;
}

.detail-hint {
  margin: 14px 0 0;
  padding-top: 10px;
  color: var(--color-text-placeholder);
  font-size: 11px;
  line-height: 1.6;
  border-top: 1px dashed var(--color-border);
}
</style>
