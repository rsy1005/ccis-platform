<script setup lang="ts">
import { ElMessage } from 'element-plus'
import { computed, ref, watch } from 'vue'
import { useDict } from '@/composables/useDict'
import { useRequest } from '@/composables/useRequest'
import {
  fetchExampleCategories,
  fetchExampleDetail,
  updateExample,
} from '@/shared/api/example-table-api'
import { formatDate } from '@/utils/format-date'
import { formatMoney } from '@/utils/format-money'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  rowId: number | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  refreshed: []
}>()

const {
  loading: detailLoading,
  data: detail,
  execute: loadDetail,
  reset: resetDetail,
} = useRequest(fetchExampleDetail)
const {
  loading: categoryLoading,
  data: categories,
  execute: loadCategories,
  reset: resetCategories,
} = useRequest(fetchExampleCategories)
const { label: statusLabel } = useDict('user_status')
const category = ref('')
const saving = ref(false)
const openedToken = ref(0)

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const amountText = computed(() => formatMoney(detail.value?.amount))
const createdText = computed(() => formatDate(detail.value?.createdAt))
const statusText = computed(() => {
  const status = detail.value?.status
  return status === undefined ? '' : statusLabel(status)
})

watch(
  () => props.modelValue,
  (opened) => {
    openedToken.value += 1
    const token = openedToken.value
    category.value = ''
    resetDetail()
    resetCategories()
    if (!opened || props.rowId === null) {
      return
    }
    void loadDetail(props.rowId)
      .then((row) => {
        if (token !== openedToken.value) {
          return
        }
        category.value = row.category
      })
      .catch(() => {
        // 错误提示由请求拦截器或 showActionError 处理
      })
    void loadCategories().catch(() => {
      // 下拉数据失败时保留空选项，错误提示已由拦截器弹出
    })
  },
)

async function handleConfirm() {
  if (props.rowId === null || saving.value) {
    return
  }
  saving.value = true
  try {
    await updateExample(props.rowId, { category: category.value })
    ElMessage.success('已保存')
    emit('refreshed')
    visible.value = false
  } catch (error) {
    showActionError(error)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="示例详情" width="520px">
    <div v-loading="detailLoading">
      <el-descriptions v-if="detail" :column="1" border>
        <el-descriptions-item label="名称">
          {{ detail.name }}
        </el-descriptions-item>
        <el-descriptions-item label="状态">
          {{ statusText }}
        </el-descriptions-item>
        <el-descriptions-item label="金额">
          {{ amountText }}
        </el-descriptions-item>
        <el-descriptions-item label="创建时间">
          {{ createdText }}
        </el-descriptions-item>
      </el-descriptions>
      <el-empty v-else description="暂无详情" />
      <el-form class="detail-dialog__form" label-width="72px">
        <el-form-item label="分类">
          <el-select
            v-model="category"
            placeholder="请选择分类"
            :loading="categoryLoading"
            class="detail-dialog__select"
          >
            <el-option
              v-for="item in categories ?? []"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
      </el-form>
    </div>
    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button
        type="primary"
        :loading="saving"
        :disabled="saving || detailLoading || !detail"
        @click="handleConfirm"
      >
        确定
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.detail-dialog__form {
  margin-top: var(--spacing-lg);
}

.detail-dialog__select {
  width: 100%;
}
</style>
