import { BellIcon } from 'lucide-react'
import { useEffect, useState } from 'react'
import { Link } from 'react-router'

import { Button } from '@/components/ui/button'
import { api } from '@/lib/api'

// The admin header's bell: the unread count of the inbox, checked every minute.
export function HeaderBell() {
  const [unread, setUnread] = useState(0)

  useEffect(() => {
    let live = true
    const check = () =>
      api<{ unread: number }>('/admin/notifications/unread')
        .then((data) => live && setUnread(data.unread))
        .catch(() => undefined)
    void check()
    const timer = window.setInterval(check, 60_000)
    window.addEventListener('focus', check)
    window.addEventListener('inbox-changed', check)
    return () => {
      live = false
      window.clearInterval(timer)
      window.removeEventListener('focus', check)
      window.removeEventListener('inbox-changed', check)
    }
  }, [])

  return (
    <Button variant="ghost" size="icon" className="relative" nativeButton={false} render={<Link to="/notifications" aria-label={unread ? `Inbox, ${unread} unread` : 'Inbox'} />}>
      <BellIcon />
      {unread > 0 && (
        <span className="bg-destructive absolute -top-0.5 -right-0.5 min-w-4 rounded-full px-1 text-center text-[10px] leading-4 font-semibold text-white tabular-nums">{unread > 99 ? '99+' : unread}</span>
      )}
    </Button>
  )
}
