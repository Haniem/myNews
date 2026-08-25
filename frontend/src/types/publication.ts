export type PublicationType = 'news' | 'announcement' | 'event' | 'official' | 'alert'

export interface Publication {
  id: number
  type: PublicationType
  status: string
  title: string
  body: string
  body_html?: string
  cover_url?: string
  attachments?: { id: number; name: string; mime_type: string; kind: 'image' | 'video' | 'file'; size: number; url: string }[]
  category?: string
  is_pinned: boolean
  published_at: string
  author: { id: number; name: string }
  city: { id: number; name: string; region: string }
  district?: { id: number; name: string }
  organization?: { id: number; name: string }
  event?: {
    starts_at: string
    ends_at?: string
    venue: string
    capacity?: number
    weather_forecast?: {
      temperature_max?: number
      temperature_min?: number
      precipitation_probability?: number
    }
  }
  comments_count: number
  views_count: number
  likes_count?: number
  liked_by_me?: boolean
  unique_views_count: number
}
