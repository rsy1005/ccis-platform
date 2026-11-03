import type { FormInstance, FormRules } from 'element-plus'
import { ref } from 'vue'

export function useFormValidate<T extends object>(rules: FormRules<T>) {
  const formRef = ref<FormInstance>()

  async function validate() {
    if (!formRef.value) {
      return false
    }
    try {
      await formRef.value.validate()
      return true
    } catch {
      return false
    }
  }

  function resetFields() {
    formRef.value?.resetFields()
  }

  function clearValidate() {
    formRef.value?.clearValidate()
  }

  return { formRef, rules, validate, resetFields, clearValidate }
}
