export function safeRedirect(value: unknown, fallback = '/dispatch') {
  if (typeof value !== 'string') {
    return fallback
  }
  if (!value.startsWith('/') || value.startsWith('//') || value.includes('\\')) {
    return fallback
  }
  return value
}
