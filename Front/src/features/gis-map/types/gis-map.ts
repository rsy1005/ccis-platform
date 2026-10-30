export interface GeoJson {
  type: string
  features: Array<{
    geometry: {
      type: string
      coordinates: number[][][][] | number[][][]
    }
  }>
}

export interface CollabNode {
  id: string
  name: string
  tier: 0 | 1 | 2
  lng: number
  lat: number
  er?: number
  bedsFree?: number
  tight?: boolean
}

export interface CollabLink {
  from: string
  to: string
}

export interface CollabRegionPack {
  nodes: CollabNode[]
  links: CollabLink[]
}
