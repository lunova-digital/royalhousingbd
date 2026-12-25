import { CheckCheckIcon, Trash2Icon } from 'lucide-react'
import { useCallback, useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router'

import { PageHeader } from '@/components/page-header'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { api, ApiError } from '@/lib/api'

import { ago, type InboxItem } from '../types'

// Everything that happened on the site, newest first. A line stays here whether or not its email is on.
export function InboxPage() {
  const [params, setParams] = useSearchParams()
  const filter = params.get('filter') === 'unread' ? 'unread' : 'all'
  const [items, setItems] = useState<InboxItem[] | null>(null)
  const [unread, setUnread] = useState(0)
  const [error, setError] = useState<string | null>(null)

  const load = useCallback(async () => {
    try {
      const data = await api<{ items: InboxItem[]; unread: number }>(`/admin/notifications?filter=${filter}&per_page=100`)
      setItems(data.items)
      setUnread(data.unread)
    } catch {
      setError('Could not load the inbox.')
    }
  }, [filter])

  useEffect(() => {
    void load()
  }, [load])

  const changed = (count: number) => {
    setUnread(count)
    window.dispatchEvent(new Event('inbox-changed'))
  }

  const markRead = async (item: InboxItem) => {
    if (item.read_at) return
    try {
      const data = await api<{ unread: number }>(`/admin/notifications/${item.id}/read`, { method: 'POST' })
      setItems((rows) => rows?.map((r) => (r.id === item.id ? { ...r, read_at: new Date().toISOString() } : r)) ?? null)
      changed(data.unread)
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Could not mark it as read.')
    }
  }

  const readAll = async () => {
    const data = await api<{ unread: number }>('/admin/notifications/read-all', { method: 'POST' })
    changed(data.unread)
    await load()
  }

  const remove = async (item: InboxItem) => {
    const data = await api<{ unread: number }>(`/admin/notifications/${item.id}`, { method: 'DELETE' })
    setItems((rows) => rows?.filter((r) => r.id !== item.id) ?? null)
    changed(data.unread)
  }

  return (
    <div className="grid gap-6">
      <PageHeader
        title="Inbox"
        description={`${unread} unread. Bookings, new members, contact messages and reminders. Choose what is also emailed under Notification settings.`}
        actions={
          <div className="flex gap-2">
            <Button variant="outline" onClick={() => void readAll()} disabled={unread === 0}><CheckCheckIcon /> Mark all read</Button>
            <Button variant="outline" nativeButton={false} render={<Link to="/notifications/settings" />}>Notification settings</Button>
          </div>
        }
      />
      {error && <Alert variant="destructive">{error}</Alert>}
      <Tabs value={filter} onValueChange={(value) => setParams(value === 'unread' ? { filter: 'unread' } : {})}>
        <TabsList>
          <TabsTrigger value="all">All</TabsTrigger>
          <TabsTrigger value="unread">Unread</TabsTrigger>
        </TabsList>
      </Tabs>

      <div className="divide-y rounded-lg border">
        {items === null ? (
          <p className="text-muted-foreground p-8 text-center text-sm">Loading…</p>
        ) : items.length === 0 ? (
          <p className="text-muted-foreground p-8 text-center text-sm">Nothing here yet.</p>
        ) : (
          items.map((item) => (
            <div key={item.id} className={`flex items-start gap-3 p-4 ${item.read_at ? '' : 'bg-accent/40'}`}>
              <span className={`mt-1.5 size-2 shrink-0 rounded-full ${item.read_at ? 'bg-transparent' : 'bg-destructive'}`} aria-hidden />
              <div className="min-w-0 flex-1">
                <div className="font-medium">{item.title}</div>
                {item.body && <p className="text-muted-foreground mt-0.5 text-sm whitespace-pre-line">{item.body}</p>}
                <div className="text-muted-foreground mt-1 text-xs">{ago(item.created_at)}</div>
              </div>
              <div className="flex shrink-0 items-center gap-1">
                {item.url && (
                  <Button variant="outline" size="sm" nativeButton={false} render={<Link to={item.url} onClick={() => void markRead(item)} />}>Open</Button>
                )}
                {!item.read_at && <Button variant="ghost" size="sm" onClick={() => void markRead(item)}>Mark read</Button>}
                <Button variant="ghost" size="icon" aria-label="Delete" onClick={() => void remove(item)}><Trash2Icon /></Button>
              </div>
            </div>
          ))
        )}
      </div>
    </div>
  )
}
