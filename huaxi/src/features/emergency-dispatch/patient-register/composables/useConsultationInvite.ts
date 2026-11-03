import type { ConsultationInviteResult } from '@/mocks/patient-register-mock'
import { computed, onUnmounted, ref } from 'vue'
import { mockSendConsultationInvite } from '@/mocks/patient-register-mock'

const MOBILE_PATTERN = /^1\d{10}$/
const RESEND_COOLDOWN_SECONDS = 60

interface InviteTarget {
  patientNo: string
  patientName: string
}

/** 会诊邀请短信的交互状态与发送动作。 */
export function useConsultationInvite() {
  const phone = ref('')
  const sending = ref(false)
  const result = ref<ConsultationInviteResult | null>(null)
  const countdown = ref(0)

  let timer: number | undefined

  const phoneValid = computed(() => MOBILE_PATTERN.test(phone.value.trim()))
  const canSend = computed(() => phoneValid.value && !sending.value && countdown.value === 0)

  function stopCountdown() {
    if (timer !== undefined) {
      window.clearInterval(timer)
      timer = undefined
    }
  }

  function startCountdown() {
    stopCountdown()
    countdown.value = RESEND_COOLDOWN_SECONDS
    timer = window.setInterval(() => {
      countdown.value -= 1
      if (countdown.value <= 0) {
        stopCountdown()
      }
    }, 1000)
  }

  function reset(defaultPhone: string) {
    stopCountdown()
    phone.value = defaultPhone
    sending.value = false
    result.value = null
    countdown.value = 0
  }

  async function send(target: InviteTarget) {
    if (!canSend.value) {
      return false
    }
    sending.value = true
    try {
      result.value = await mockSendConsultationInvite({
        patientNo: target.patientNo,
        patientName: target.patientName,
        phone: phone.value.trim(),
      })
      startCountdown()
      return true
    } finally {
      sending.value = false
    }
  }

  onUnmounted(stopCountdown)

  return {
    phone,
    sending,
    result,
    countdown,
    phoneValid,
    canSend,
    reset,
    send,
  }
}
