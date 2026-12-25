export interface InboxItem {
  id: number
  event: string
  title: string
  body: string | null
  url: string | null
  read_at: string | null
  created_at: string
}

export interface Rule {
  event: string
  label: string
  hint: string
  email_enabled: boolean
  inbox_enabled: boolean
  recipients: string
}

export interface Lead {
  id: number
  name: string
  phone: string | null
  email: string | null
  subject: string | null
  message: string
  locale: string
  source_url: string | null
  status: 'new' | 'handled'
  created_at: string
}

export const ago = (iso: string) => {
  const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000))
  if (minutes < 1) return 'just now'
  if (minutes < 60) return `${minutes} min ago`
  if (minutes < 1440) return `${Math.round(minutes / 60)} h ago`
  return new Date(iso).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' })
}
