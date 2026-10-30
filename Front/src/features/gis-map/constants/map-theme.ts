export type MapThemeId = 'mono' | 'cyber' | 'jade' | 'amber'

export interface MapTheme3D {
  terrainTop: number
  terrainSide: number
  terrainEmissiveTop: number
  terrainEmissiveSide: number
  edgeGlow: number
  gridPrimary: number
  gridSecondary: number
  flowLine: number
  ambient: number
  keyLight: number
  rimLight: number
  markerByTier: [number, number, number]
  pulse: number
  labelCss: string
  accentCss: string
}

export interface MapTheme {
  id: MapThemeId
  label: string
  swatch: string
  three: MapTheme3D
}

export function hexToThree(hex: string): number {
  return Number.parseInt(hex.replace('#', ''), 16)
}

const mono: MapTheme = {
  id: 'mono',
  label: '黑白',
  swatch: '#e5e5e5',
  three: {
    terrainTop: hexToThree('#525252'),
    terrainSide: hexToThree('#262626'),
    terrainEmissiveTop: hexToThree('#171717'),
    terrainEmissiveSide: hexToThree('#0a0a0a'),
    edgeGlow: hexToThree('#fafafa'),
    gridPrimary: hexToThree('#404040'),
    gridSecondary: hexToThree('#141414'),
    flowLine: hexToThree('#d4d4d4'),
    ambient: hexToThree('#737373'),
    keyLight: hexToThree('#f5f5f5'),
    rimLight: hexToThree('#e5e5e5'),
    markerByTier: [hexToThree('#ffffff'), hexToThree('#d4d4d4'), hexToThree('#a3a3a3')],
    pulse: hexToThree('#ffffff'),
    labelCss: '#f5f5f5',
    accentCss: '#a3a3a3',
  },
}

const cyber: MapTheme = {
  id: 'cyber',
  label: '科技蓝',
  swatch: '#0ea5e9',
  three: {
    terrainTop: hexToThree('#2f7fd6'),
    terrainSide: hexToThree('#1d5aa6'),
    terrainEmissiveTop: hexToThree('#1a56b0'),
    terrainEmissiveSide: hexToThree('#153a63'),
    edgeGlow: hexToThree('#67e8f9'),
    gridPrimary: hexToThree('#2f6396'),
    gridSecondary: hexToThree('#173354'),
    flowLine: hexToThree('#22d3ee'),
    ambient: hexToThree('#8ab4e0'),
    keyLight: hexToThree('#e8f6ff'),
    rimLight: hexToThree('#67e8f9'),
    markerByTier: [hexToThree('#67e8f9'), hexToThree('#38bdf8'), hexToThree('#fbbf24')],
    pulse: hexToThree('#ffffff'),
    labelCss: '#f8fafc',
    accentCss: '#7dd3fc',
  },
}

const jade: MapTheme = {
  id: 'jade',
  label: '翡翠',
  swatch: '#10b981',
  three: {
    terrainTop: hexToThree('#047857'),
    terrainSide: hexToThree('#064e3b'),
    terrainEmissiveTop: hexToThree('#022c22'),
    terrainEmissiveSide: hexToThree('#14532d'),
    edgeGlow: hexToThree('#6ee7b7'),
    gridPrimary: hexToThree('#134e4a'),
    gridSecondary: hexToThree('#042f2e'),
    flowLine: hexToThree('#5eead4'),
    ambient: hexToThree('#3d6b5a'),
    keyLight: hexToThree('#a7f3d0'),
    rimLight: hexToThree('#34d399'),
    markerByTier: [hexToThree('#2dd4bf'), hexToThree('#a78bfa'), hexToThree('#fb7185')],
    pulse: hexToThree('#ecfdf5'),
    labelCss: '#ecfdf5',
    accentCss: '#6ee7b7',
  },
}

const amber: MapTheme = {
  id: 'amber',
  label: '琥珀',
  swatch: '#f59e0b',
  three: {
    terrainTop: hexToThree('#b45309'),
    terrainSide: hexToThree('#78350f'),
    terrainEmissiveTop: hexToThree('#451a03'),
    terrainEmissiveSide: hexToThree('#292524'),
    edgeGlow: hexToThree('#fcd34d'),
    gridPrimary: hexToThree('#44403c'),
    gridSecondary: hexToThree('#1c1917'),
    flowLine: hexToThree('#fbbf24'),
    ambient: hexToThree('#6b5344'),
    keyLight: hexToThree('#fde68a'),
    rimLight: hexToThree('#f59e0b'),
    markerByTier: [hexToThree('#fbbf24'), hexToThree('#c084fc'), hexToThree('#f87171')],
    pulse: hexToThree('#fffbeb'),
    labelCss: '#fef3c7',
    accentCss: '#fcd34d',
  },
}

export const MAP_THEMES: Record<MapThemeId, MapTheme> = {
  mono,
  cyber,
  jade,
  amber,
}

export const MAP_THEME_LIST: MapTheme[] = [mono, cyber, jade, amber]

export function isMapThemeId(id: string | null | undefined): id is MapThemeId {
  return !!id && id in MAP_THEMES
}

export function resolveMapThemeId(fallback: MapThemeId = 'cyber'): MapThemeId {
  const raw = new URLSearchParams(typeof location !== 'undefined' ? location.search : '').get(
    'theme',
  )
  return isMapThemeId(raw) ? raw : fallback
}

export function getMapTheme(id: MapThemeId = resolveMapThemeId()): MapTheme {
  return MAP_THEMES[id]
}

export function setMapThemeInUrl(id: MapThemeId) {
  const url = new URL(location.href)
  url.searchParams.set('theme', id)
  history.replaceState(null, '', url.toString())
}
