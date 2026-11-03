let sharedContext: AudioContext | null = null

/** 手机演示按键提示音 */
export function playDemoKeyTone() {
  if (typeof AudioContext === 'undefined') {
    return
  }
  sharedContext ??= new AudioContext()
  const context = sharedContext
  const oscillator = context.createOscillator()
  const gain = context.createGain()
  const start = context.currentTime

  oscillator.frequency.setValueAtTime(880, start)
  gain.gain.setValueAtTime(0.06, start)
  gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.08)

  oscillator.connect(gain)
  gain.connect(context.destination)
  oscillator.start(start)
  oscillator.stop(start + 0.09)
}
