<script setup lang="ts">
import type {
  QualityStandard,
  StandardCategory,
  StandardDefaultLevel,
  StandardItemInput,
  StandardPayload,
} from '../types/quality-standard'
import { Delete, Plus } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { computed, reactive, watch } from 'vue'
import {
  STANDARD_CATEGORY_OPTIONS,
  STANDARD_DEFAULT_LEVEL_OPTIONS,
} from '../constants/quality-standard-options'

interface Props {
  modelValue: boolean
  standard: QualityStandard | null
  submitting?: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  submit: [payload: StandardPayload]
}>()

const form = reactive({
  name: '',
  category: 'core_system' as StandardCategory,
  applicableScope: '全院',
  description: '',
  targetRate: 90,
  defaultLevel: 'general' as StandardDefaultLevel,
  defaultDueDays: 7,
  changeNote: '',
  items: [] as StandardItemInput[],
})

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isEdit = computed(() => Boolean(props.standard))
const title = computed(() => (isEdit.value ? '编辑质控标准' : '新增质控标准'))

function resetForm() {
  const standard = props.standard
  form.name = standard?.name ?? ''
  form.category = standard?.category ?? 'core_system'
  form.applicableScope = standard?.applicableScope ?? '全院'
  form.description = standard?.description ?? ''
  form.targetRate = standard?.targetRate ?? 90
  form.defaultLevel = standard?.defaultLevel ?? 'general'
  form.defaultDueDays = standard?.defaultDueDays ?? 7
  form.changeNote = ''
  form.items = standard
    ? standard.items.map((item) => ({
        id: item.id,
        name: item.name,
        requirement: item.requirement,
      }))
    : [{ name: '', requirement: '' }]
}

function addItem() {
  form.items.push({ name: '', requirement: '' })
}

function removeItem(index: number) {
  if (form.items.length <= 1) {
    return
  }
  form.items.splice(index, 1)
}

function handleSubmit() {
  if (!form.name.trim()) {
    ElMessage.warning('请填写标准名称')
    return
  }
  if (!form.applicableScope.trim()) {
    ElMessage.warning('请填写适用范围')
    return
  }
  if (form.targetRate < 0 || form.targetRate > 100) {
    ElMessage.warning('目标达标率需在 0-100 之间')
    return
  }
  if (form.defaultDueDays <= 0) {
    ElMessage.warning('默认整改期限需大于 0 天')
    return
  }
  if (!form.items.length || form.items.some((item) => !item.name.trim())) {
    ElMessage.warning('请至少填写一个检查项名称')
    return
  }
  if (isEdit.value && !form.changeNote.trim()) {
    ElMessage.warning('请填写本次版本变更说明')
    return
  }
  emit('submit', {
    name: form.name,
    category: form.category,
    applicableScope: form.applicableScope,
    description: form.description,
    targetRate: form.targetRate,
    defaultLevel: form.defaultLevel,
    defaultDueDays: form.defaultDueDays,
    items: form.items.map((item) => ({
      id: item.id,
      name: item.name,
      requirement: item.requirement,
    })),
    changeNote: form.changeNote,
  })
}

watch(
  () => props.modelValue,
  (visibleValue) => {
    if (visibleValue) {
      resetForm()
    }
  },
)
</script>

<template>
  <el-dialog v-model="visible" :title="title" width="620px" destroy-on-close>
    <el-form :model="form" label-width="96px" class="standard-form">
      <el-form-item label="标准名称" required>
        <el-input v-model="form.name" maxlength="60" placeholder="如 危急值报告与处置闭环标准" />
      </el-form-item>

      <div class="form-grid">
        <el-form-item label="标准分类" required>
          <el-select v-model="form.category" class="form-grid__control">
            <el-option
              v-for="item in STANDARD_CATEGORY_OPTIONS"
              :key="item.value"
              :value="item.value"
              :label="item.label"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="适用范围" required>
          <el-input v-model="form.applicableScope" maxlength="30" placeholder="全院或具体科室" />
        </el-form-item>
      </div>

      <div class="form-grid">
        <el-form-item label="目标达标率" required>
          <el-input-number
            v-model="form.targetRate"
            :min="0"
            :max="100"
            :step="1"
            controls-position="right"
            class="form-grid__control"
          />
        </el-form-item>

        <el-form-item label="默认级别" required>
          <el-select v-model="form.defaultLevel" class="form-grid__control">
            <el-option
              v-for="item in STANDARD_DEFAULT_LEVEL_OPTIONS"
              :key="item.value"
              :value="item.value"
              :label="item.label"
            />
          </el-select>
        </el-form-item>
      </div>

      <el-form-item label="默认整改期限" required>
        <el-input-number
          v-model="form.defaultDueDays"
          :min="1"
          :max="365"
          :step="1"
          controls-position="right"
          class="due-days-input"
        />
        <span class="form-unit">天</span>
      </el-form-item>

      <el-form-item label="标准说明">
        <el-input
          v-model="form.description"
          type="textarea"
          :rows="2"
          maxlength="160"
          show-word-limit
          placeholder="简要说明标准的适用范围与目的"
        />
      </el-form-item>

      <el-form-item label="检查项" required>
        <div class="item-list">
          <div v-for="(item, index) in form.items" :key="index" class="item-row">
            <span class="item-row__index">{{ index + 1 }}</span>
            <div class="item-row__body">
              <el-input v-model="item.name" maxlength="40" placeholder="检查项名称" />
              <el-input
                v-model="item.requirement"
                type="textarea"
                :rows="2"
                maxlength="100"
                placeholder="检查要求，如 10 分钟内通知临床"
              />
            </div>
            <el-button
              link
              type="danger"
              :disabled="form.items.length <= 1"
              @click="removeItem(index)"
            >
              <el-icon><Delete /></el-icon>
            </el-button>
          </div>

          <el-button class="item-add" @click="addItem">
            <el-icon><Plus /></el-icon>
            添加检查项
          </el-button>
        </div>
      </el-form-item>

      <el-form-item v-if="isEdit" label="变更说明" required>
        <el-input
          v-model="form.changeNote"
          maxlength="80"
          placeholder="本次修改内容，将写入版本记录"
        />
      </el-form-item>

      <p class="standard-form__hint">
        质控标准仅维护检查项与要求，不包含满分、指标权重、阈值判定或评分等级字段。
      </p>
    </el-form>

    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit">
        {{ isEdit ? '保存修改' : '创建标准' }}
      </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.standard-form {
  padding-right: 8px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 16px;
}

.form-grid__control {
  width: 100%;
}

.due-days-input {
  width: 160px;
}

.form-unit {
  margin-left: 8px;
  color: var(--color-text-secondary);
  font-size: var(--font-size-xs);
}

.item-list {
  width: 100%;
  padding: 10px 12px;
  background: var(--color-bg-page);
  border: 1px solid var(--color-border);
  border-radius: 6px;
}

.item-row {
  display: flex;
  gap: 10px;
  align-items: flex-start;
  padding: 10px 0;
  border-bottom: 1px dashed var(--color-border);
}

.item-row__index {
  flex: none;
  width: 22px;
  height: 22px;
  color: var(--color-primary);
  font-size: 11px;
  line-height: 22px;
  text-align: center;
  background: var(--color-primary-soft);
  border-radius: 50%;
}

.item-row__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
}

.item-add {
  width: 100%;
  margin-top: 10px;
  border-style: dashed;
}

.standard-form__hint {
  margin: 0;
  padding: 10px 12px;
  color: var(--color-text-placeholder);
  font-size: 11px;
  line-height: 1.6;
  background: var(--color-bg-page);
  border-radius: 4px;
}
</style>
