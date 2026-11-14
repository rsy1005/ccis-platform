<!-- 患者转床弹窗：仅可选择同院内空闲床位，患者随迁，原床回空闲 -->
<script setup lang="ts">
import type { BedListItem } from '@/shared/api/bed-overview-api'
import { ElMessage } from 'element-plus'
import { computed, nextTick, ref, watch } from 'vue'
import { requiredSelect } from '@/constants/validation'
import { fetchBedList, transferBed } from '@/shared/api/bed-overview-api'
import { showActionError } from '@/utils/request'

const props = defineProps<{
  modelValue: boolean
  bed: BedListItem | null
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
  confirmed: []
}>()

const formRef = ref()
const targetBedId = ref('')
const options = ref<BedListItem[]>([])
const loading = ref(false)
const submitting = ref(false)

const rules = { targetBedId: [requiredSelect('请选择目标床位')] }

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

watch(
  () => props.modelValue,
  (opened) => {
    if (!opened) {
      return
    }
    targetBedId.value = ''
    void loadTargets()
    void nextTick(() => formRef.value?.clearValidate())
  },
)

/** 拉取同院空闲床位作为转床目标，排除当前床位 */
async function loadTargets() {
  if (!props.bed) {
    return
  }
  loading.value = true
  try {
    const page = await fetchBedList({
      pageNum: 1,
      pageSize: 200,
      hospital: props.bed.hospital,
      deptType: '',
      status: 'AVAILABLE',
      keyword: '',
    })
    options.value = page.list.filter((item) => item.id !== props.bed?.id)
  } catch (error) {
    options.value = []
    showActionError(error)
  } finally {
    loading.value = false
  }
}

async function handleSubmit() {
  if (!formRef.value || !props.bed) {
    return
  }
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) {
    return
  }
  submitting.value = true
  try {
    await transferBed(props.bed.id, targetBedId.value)
    const target = options.value.find((item) => item.id === targetBedId.value)
    ElMessage.success(`患者已转入 ${target?.bedNo ?? '目标床位'}`)
    emit('confirmed')
    visible.value = false
  } catch (error) {
    showActionError(error)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <el-dialog v-model="visible" title="患者转床" width="460px" :close-on-click-modal="false">
    <el-descriptions v-if="bed" :column="2" size="small" class="tbd-bed" border>
      <el-descriptions-item label="当前床位">{{ bed.bedNo }}</el-descriptions-item>
      <el-descriptions-item label="患者">{{ bed.patient?.name ?? '—' }}</el-descriptions-item>
    </el-descriptions>

    <el-form ref="formRef" :model="{ targetBedId }" :rules="rules" label-width="72px">
      <el-form-item label="目标床位" prop="targetBedId">
        <el-select
          v-model="targetBedId"
          v-loading="loading"
          class="tbd-select"
          filterable
          placeholder="仅显示本院空闲床位"
        >
          <el-option
            v-for="item in options"
            :key="item.id"
            :label="`${item.bedNo} · ${item.deptName}`"
            :value="item.id"
          />
        </el-select>
      </el-form-item>
    </el-form>

    <template #footer>
      <el-button @click="visible = false"> 取消 </el-button>
      <el-button type="primary" :loading="submitting" @click="handleSubmit"> 确认转床 </el-button>
    </template>
  </el-dialog>
</template>

<style scoped lang="scss">
.tbd-bed {
  margin-bottom: var(--spacing-md);
}

.tbd-select {
  width: 100%;
}
</style>
