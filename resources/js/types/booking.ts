export type BookingType = 'online' | 'admin'

export interface Paginator<T> {
  data: T[]
  total: number
  current_page?: number
  last_page?: number
  prev_page_url?: string | null
  next_page_url?: string | null
  links?: { url: string | null; label: string; active: boolean }[]
}

export interface Booking {
  id: number
  event_id: number
  name?: string | null
  type?: BookingType
  created_by_name?: string | null
  comment?: string | null
  booking_code?: string | null
  picked_up_at?: string | null
  created_at?: string | null
  user_name?: string | null
  seat_label?: string | null
  event_name?: string
  event_starts_at?: string | null
  event_reservation_ends_at?: string | null
  room_name?: string
}
