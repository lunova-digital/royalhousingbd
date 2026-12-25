import { BellIcon, InboxIcon, SlidersHorizontalIcon } from 'lucide-react'
import { HeaderActions, registerModule } from '@admin/js'

import { addToGroup } from '@/lib/menu'

import { HeaderBell } from './header-bell'
import { InboxPage } from './pages/inbox-page'
import { LeadsPage } from './pages/leads-page'
import { SettingsPage } from './pages/settings-page'

registerModule({
  id: 'notification',
  order: 4,
  menuFilter: (menu) =>
    [
      { label: 'Inbox', icon: BellIcon, path: '/notifications' },
      { label: 'Contact messages', icon: InboxIcon, path: '/leads' },
      { label: 'Notification settings', icon: SlidersHorizontalIcon, path: '/notifications/settings' },
    ].reduce((m, item) => addToGroup(m, 'Leads', item), menu),
  routes: [
    { path: 'notifications', element: <InboxPage /> },
    { path: 'notifications/settings', element: <SettingsPage /> },
    { path: 'leads', element: <LeadsPage /> },
  ],
  // The bell in the admin header, on every page.
  fills: (
    <HeaderActions.Fill>
      <HeaderBell />
    </HeaderActions.Fill>
  ),
})
