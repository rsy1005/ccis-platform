export function mapFieldErrors(errors: unknown): Record<string, string> {
  if (!errors || typeof errors !== 'object') {
    return {}
  }
  const result: Record<string, string> = {}
  for (const [key, messages] of Object.entries(errors)) {
    if (Array.isArray(messages) && typeof messages[0] === 'string' && messages[0]) {
      result[key] = messages[0]
    }
  }
  return result
}
