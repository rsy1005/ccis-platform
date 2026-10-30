<script setup lang="ts">
import type { DictItemRow, DictTypeRow } from '@/shared/api/dict-settings-api'
import { ElMessage, ElMessageBox } from 'element-plus'
import { computed, onMounted, ref, watch } from 'vue'
import DictItemDialog from '@/features/system-config/dict-settings/components/DictItemDialog.vue'
import { getDictDisplay } from '@/features/system-config/dict-settings/constants/dict-display'
import {
  deleteDictItem,
  fetchDictItems,
  fetchDictTypes,
  saveDictItem,
} from '@/shared/api/dict-settings-api'

type TagType = 'success' | 'danger' | 'warning' | 'primary' | 'info'

const types = ref<DictTypeRow[]>([])
const typesLoading = ref(false)
const selectedCode = ref('')
const items = ref<DictItemRow[]>([])
const loading = ref(false)
const dialogVisible = ref(false)
const editingItem = ref<DictItemRow | null>(null)

const selectedType = computed(
  () => types.value.find((item) => item.code === selectedCode.value) ?? null,
)

const display = computed(() => getDictDisplay(selectedCode.value))

watch(selectedCode, () => {
  void loadItems()
})

onMounted(() => {
  void loadTypes()
})

async function loadTypes() {
  typesLoading.value = true
  try {
    types.value = await fetchDictTypes()
    if (!selectedCode.value && types.value.length > 0) {
      selectedCode.value = types.value[0].code
    }
  } finally {
    typesLoading.value = false
  }
}

async function loadItems() {
  if (!selectedCode.value) {
    items.value = []
    return
  }
  loading.value = true
  try {
    items.value = await fetchDictItems(selectedCode.value)
  } finally {
    loading.value = false
  }
}

function colorTagType(color: string): TagType {
  if (color === 'green') {
    return 'success'
  }
  if (color === 'red' || color === 'purple') {
    return 'danger'
  }
  if (color === 'orange') {
    return 'warning'
  }
  if (color === 'blue' || color === 'cyan') {
    return 'primary'
  }
  return 'info'
}

function openCreate() {
  editingItem.value = null
  dialogVisible.value = true
}

function openEdit(row: DictItemRow) {
  editingItem.value = row
  dialogVisible.value = true
}

async function handleSaved() {
  await loadItems()
  await loadTypes()
}

async function handleToggle(row: DictItemRow) {
  await saveDictItem(selectedCode.value, { ...row, enabled: !row.enabled })
  ElMessage.success(row.enabled ? '已停用（演示）' : '已启用（演示）')
  await loadItems()
}

async function handleDelete(row: DictItemRow) {
  try {
    await ElMessageBox.confirm(`确认删除「${row.label}」？删除后不可恢复。`, '删除', {
      type: 'warning',
      confirmButtonText: '删除',
      cancelButtonText: '取消',
    })
  } catch {
    return
  }
  await deleteDictItem(selectedCode.value, row.id)
  ElMessage.success('已删除（演示）')
  await loadItems()
  await loadTypes()
}
</script>

<template>
  <section class="feature-page dict-page">
    <header class="dict-page__head">
      <h1 class="page-title">基础设置</h1>
      <span class="dict-page__hint">维护职位、权限、评分与质控规则等系统配置项</span>
    </header>

    <div class="dict-layout">
      <aside v-loading="typesLoading" class="dict-types">
        <div class="dict-types__title">设置分类</div>
        <button
          v-for="type in types"
          :key="type.id"
          type="button"
          class="dict-type"
          :class="{ 'is-active': type.code === selectedCode }"
          @click="selectedCode = type.code"
        >
          <span class="dict-type__name">{{ type.name }}</span>
          <span class="dict-type__count">{{ type.itemCount }}</span>
        </button>
      </aside>

      <section v-loading="loading" class="dict-items">
        <div class="dict-items__head">
          <div class="dict-items__title">
            <strong>{{ selectedType?.name ?? '请选择分类' }}</strong>
            <span v-if="selectedType" class="dict-items__remark">{{ selectedType.remark }}</span>
          </div>
          <el-button type="primary" :disabled="!selectedType" @click="openCreate">
            新增{{ display.addLabel }}
          </el-button>
        </div>

        <el-table :data="items" border :empty-text="`暂无${display.addLabel}`">
          <el-table-column :label="display.nameLabel" min-width="150">
            <template #default="{ row }">
              <el-tag v-if="row.color" :type="colorTagType(row.color)" effect="light">
                {{ row.label }}
              </el-tag>
              <span v-else class="dict-items__label">{{ row.label }}</span>
            </template>
          </el-table-column>
          <el-table-column :label="display.valueLabel" min-width="120">
            <template #default="{ row }">
              <span class="dict-items__value">{{ row.value }}</span>
            </template>
          </el-table-column>
          <el-table-column :label="display.remarkLabel" min-width="260" show-overflow-tooltip>
            <template #default="{ row }">
              {{ row.remark || '—' }}
            </template>
          </el-table-column>
          <el-table-column label="排序" width="90" prop="sort" />
          <el-table-column label="状态" width="100">
            <template #default="{ row }">
              <el-tag :type="row.enabled ? 'success' : 'info'" effect="plain">
                {{ row.enabled ? '启用' : '停用' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="180" fixed="right">
            <template #default="{ row }">
              <div class="row-actions">
                <el-button link type="primary" @click="openEdit(row)"> 编辑 </el-button>
                <el-button link :type="row.enabled ? 'info' : 'success'" @click="handleToggle(row)">
                  {{ row.enabled ? '停用' : '启用' }}
                </el-button>
                <el-button link type="danger" @click="handleDelete(row)"> 删除 </el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>
      </section>
    </div>

    <DictItemDialog
      v-model="dialogVisible"
      :dict-code="selectedCode"
      :item="editingItem"
      :display="display"
      @saved="handleSaved"
    />
  </section>
</template>

<style scoped lang="scss">
.dict-page {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-md);
  height: 100%;
}

.dict-page__head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: var(--spacing-lg);

  .page-title {
    margin: 0;
  }
}

.dict-page__hint {
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.dict-layout {
  display: grid;
  flex: 1;
  grid-template-columns: 220px 1fr;
  gap: var(--spacing-md);
  min-height: 0;
}

.dict-types {
  display: flex;
  flex-direction: column;
  gap: var(--spacing-xs);
  padding: var(--spacing-md);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.dict-types__title {
  padding: 0 var(--spacing-sm) var(--spacing-sm);
  font-size: var(--font-size-sm);
  font-weight: 600;
  color: var(--color-text-secondary);
  border-bottom: 1px solid var(--color-border);
}

.dict-type {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  color: var(--color-text);
  font-size: var(--font-size-sm);
  text-align: left;
  cursor: pointer;
  background: transparent;
  border: 0;
  border-radius: var(--border-radius-base);
  transition: background-color 0.15s;

  &:hover {
    background: var(--color-bg-hover);
  }

  &.is-active {
    color: var(--color-primary);
    font-weight: 600;
    background: var(--color-primary-soft);
  }

  &__name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &__count {
    font-size: var(--font-size-xs);
    color: var(--color-text-placeholder);
    font-variant-numeric: tabular-nums;
  }
}

.dict-items {
  display: flex;
  flex-direction: column;
  min-width: 0;
  padding: var(--spacing-md) var(--spacing-lg);
  background: var(--color-bg-container);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius-lg);
}

.dict-items__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--spacing-md);
  margin-bottom: var(--spacing-md);
}

.dict-items__title {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: var(--font-size-base);
}

.dict-items__remark {
  font-size: var(--font-size-xs);
  color: var(--color-text-secondary);
}

.dict-items__value {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  font-size: var(--font-size-sm);
  color: var(--color-text-secondary);
}

.dict-items__label {
  font-weight: 500;
  color: var(--color-text);
}

.is-empty {
  color: var(--color-text-placeholder);
}

.row-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0 var(--spacing-sm);

  :deep(.el-button + .el-button) {
    margin-left: 0;
  }
}
</style>
