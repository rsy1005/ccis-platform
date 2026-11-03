<script setup lang="ts">
import type { CooperationType, OrgCooperationRecord } from '@/shared/api/organizations-api'
import { onMounted, ref, watch } from 'vue'
import { usePagination } from '@/composables/usePagination'
import { COOPERATION_TYPE_OPTIONS } from '@/features/county-critical-care/organizations/constants/org-options'
import { fetchCooperationRecords } from '@/shared/api/organizations-api'

const props = defineProps<{
  orgId: string
}>()

const list = ref<OrgCooperationRecord[]>([])
const loading = ref(false)
const type = ref<CooperationType | ''>('')

const pagination = usePagination({ pageSize: 10 })
const { pageNum, pageSize, total, params, setTotal, resetPage, onPageChange, onPageSizeChange } =
  pagination

const groups = ref<Array<{ type: CooperationType; label: string; items: OrgCooperationRecord[] }>>(
  [],
)

function buildGroups() {
  const map = new Map<CooperationType, OrgCooperationRecord[]>()
  for (const record of list.value) {
    const items = map.get(record.type) ?? []
    items.push(record)
    map.set(record.type, items)
  }
  groups.value = COOPERATION_TYPE_OPTIONS.filter((item) => map.has(item.value)).map((item) => ({
    type: item.value,
    label: item.label,
    items: map.get(item.value) ?? [],
  }))
}

async function load() {
  if (!props.orgId) {
    list.value = []
    groups.value = []
    setTotal(0)
    return
  }
  loading.value = true
  try {
    const result = await fetchCooperationRecords({
      orgId: props.orgId,
      type: type.value,
      ...params.value,
    })
    list.value = result.list
    setTotal(result.total)
    buildGroups()
  } finally {
    loading.value = false
  }
}

/** 筛选条件变化回到第一页重新请求 */
function searchNow() {
  resetPage()
  void load()
}

function resetFilters() {
  type.value = ''
  searchNow()
}

function handlePageChange(page: number) {
  onPageChange(page)
  void load()
}

function handlePageSizeChange(size: number) {
  onPageSizeChange(size)
  void load()
}

watch(
  () => props.orgId,
  () => {
    resetPage()
    void load()
  },
)

onMounted(() => {
  void load()
})
</script>

<template>
  <div v-loading="loading" class="org-record-panel">
    <div class="org-record-panel__toolbar">
      <el-select
        v-model="type"
        class="org-record-panel__filter"
        placeholder="全部记录类型"
        clearable
        @change="searchNow"
      >
        <el-option
          v-for="item in COOPERATION_TYPE_OPTIONS"
          :key="item.value"
          :label="item.label"
          :value="item.value"
        />
      </el-select>
      <el-button @click="resetFilters">重置</el-button>
      <span class="org-record-panel__total">共 {{ total }} 条协作记录</span>
    </div>

    <template v-if="groups.length > 0">
      <div v-for="group in groups" :key="group.type" class="org-record-group">
        <div class="org-record-group__title">
          <span class="org-record-group__icon">
            <svg viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
              <path
                d="M10 2a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm1 4a1 1 0 1 0-2 0v5a1 1 0 0 0 .3.7l3 3a1 1 0 0 0 1.4-1.4L11 10.586V6z"
              />
            </svg>
          </span>
          {{ group.label }}（{{ group.items.length }}）
        </div>
        <ul class="org-record-list">
          <li v-for="record in group.items" :key="record.id" class="org-record-item">
            <span class="org-record-item__time">{{ record.time }}</span>
            <span class="org-record-item__summary">{{ record.summary }}</span>
            <span class="org-record-item__partner">
              · 合作：{{ record.partnerOrg }}
              <template v-if="record.cases"> · {{ record.cases }} 例</template>
            </span>
          </li>
        </ul>
      </div>
    </template>

    <el-empty v-else-if="!loading" description="该机构暂无协作记录" />

    <div class="org-record-panel__pager">
      <el-pagination
        background
        layout="total, sizes, prev, pager, next"
        :total="total"
        :current-page="pageNum"
        :page-size="pageSize"
        :page-sizes="[10, 20, 50]"
        @current-change="handlePageChange"
        @size-change="handlePageSizeChange"
      />
    </div>
  </div>
</template>

<style scoped lang="scss">
.org-record-panel {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  min-height: 120px;
}

.org-record-panel__toolbar {
  display: flex;
  gap: var(--spacing-sm);
  align-items: center;
}

.org-record-panel__filter {
  width: 160px;
}

.org-record-panel__total {
  margin-left: auto;
  font-size: var(--font-size-xs);
  color: var(--el-text-color-secondary);
}

.org-record-panel__pager {
  display: flex;
  justify-content: flex-end;
}

.org-record-group__title {
  display: flex;
  align-items: center;
  gap: var(--spacing-xs);
  margin-bottom: var(--spacing-xs);
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.org-record-group__icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
  color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
  border-radius: 50%;

  svg {
    width: 12px;
    height: 12px;
  }
}

.org-record-list {
  margin: 0;
  padding: 0;
  overflow: hidden;
  list-style: none;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: var(--border-radius-base);
}

.org-record-item {
  display: flex;
  align-items: center;
  gap: var(--spacing-sm);
  padding: 10px 14px;
  font-size: var(--font-size-xs);
  border-bottom: 1px solid var(--el-border-color-lighter);

  &:last-child {
    border-bottom: none;
  }
}

.org-record-item__time {
  flex-shrink: 0;
  min-width: 160px;
  color: var(--el-text-color-secondary);
  font-family: ui-monospace, monospace;
}

.org-record-item__summary {
  flex: 1;
  color: var(--el-text-color-primary);
}

.org-record-item__partner {
  flex-shrink: 0;
  color: var(--el-color-primary);
}
</style>
