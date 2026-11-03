export function formatMoney(value?: number | string | null, digits = 2) {
  if (value === undefined || value === null || value === '') {
    return ''
  }
  const amount = typeof value === 'number' ? value : Number(value)
  if (Number.isNaN(amount)) {
    return ''
  }
  return amount.toLocaleString('zh-CN', {
    minimumFractionDigits: digits,
    maximumFractionDigits: digits,
  })
}
