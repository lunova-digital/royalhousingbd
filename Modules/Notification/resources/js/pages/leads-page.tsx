import { CheckIcon, MailIcon, MessageCircleIcon, PhoneIcon, Trash2Icon } from 'lucide-react'
import { useCallback, useEffect, useState } from 'react'
import { useSearchParams } from 'react-router'

import { ConfirmButton } from '@/components/confirm-button'
import { PageHeader } from '@/components/page-header'
import { Alert } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { api, ApiError } from '@/lib/api'

import { ago, type Lead } from '../types'

// Messages sent from the contact form. The visitor also sent it on WhatsApp; this is the admin's copy.
export function LeadsPage() {
  const [params, setParams] = useSearchParams()
  const filter = params.get('filter') === 'new' ? 'new' : 'all'
  const [leads, setLeads] = useState<Lead[] | null>(null)
  const [fresh, setFresh] = useState(0)
  const [error, setError] = useState<string | null>(null)

  const load = useCallback(async () => {
    try {
      const data = await api<{ leads: Lead[]; new: number }>(`/admin/leads?filter=${filter}`)
      setLeads(data.leads)
      setFresh(data.new)
    } catch {
      setError('Could not load the messages.')
    }
  }, [filter])

  useEffect(() => {
    void load()
  }, [load])

  const mark = async (lead: Lead, status: Lead['status']) => {
    try {
      await api(`/admin/leads/${lead.id}`, { method: 'PUT', body: JSON.stringify({ status }) })
      await load()
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Could not update the message.')
    }
  }

  const remove = async (lead: Lead) => {
    await api(`/admin/leads/${lead.id}`, { method: 'DELETE' })
    await load()
  }

  return (
    <div className="grid gap-6">
      <PageHeader title="Contact messages" description={`${fresh} new. Sent from the Contact page; reply by phone, WhatsApp or email.`} />
      {error && <Alert variant="destructive">{error}</Alert>}
      <Tabs value={filter} onValueChange={(value) => setParams(value === 'new' ? { filter: 'new' } : {})}>
        <TabsList>
          <TabsTrigger value="all">All</TabsTrigger>
          <TabsTrigger value="new">New</TabsTrigger>
        </TabsList>
      </Tabs>

      <div className="divide-y rounded-lg border">
        {leads === null ? (
          <p className="text-muted-foreground p-8 text-center text-sm">Loading…</p>
        ) : leads.length === 0 ? (
          <p className="text-muted-foreground p-8 text-center text-sm">Nothing here yet.</p>
        ) : (
          leads.map((lead) => (
            <div key={lead.id} className="grid gap-2 p-4">
              <div className="flex flex-wrap items-center gap-2">
                <span className="font-medium">{lead.name}</span>
                <Badge variant={lead.status === 'new' ? 'default' : 'secondary'}>{lead.status === 'new' ? 'New' : 'Handled'}</Badge>
                {lead.subject && <span className="text-muted-foreground text-sm">{lead.subject}</span>}
                <span className="text-muted-foreground ml-auto text-xs">{ago(lead.created_at)}</span>
              </div>
              <p className="text-sm whitespace-pre-line">{lead.message}</p>
              <div className="flex flex-wrap items-center gap-1">
                {lead.phone && <Button variant="ghost" size="sm" nativeButton={false} render={<a href={`tel:${lead.phone}`} />}><PhoneIcon /> {lead.phone}</Button>}
                {lead.phone && <Button variant="ghost" size="sm" nativeButton={false} render={<a href={`https://wa.me/${lead.phone.replace(/\D+/g, '')}`} target="_blank" rel="noreferrer" />}><MessageCircleIcon /> WhatsApp</Button>}
                {lead.email && <Button variant="ghost" size="sm" nativeButton={false} render={<a href={`mailto:${lead.email}`} />}><MailIcon /> {lead.email}</Button>}
                <span className="ml-auto flex gap-1">
                  {lead.status === 'new' ? (
                    <Button variant="outline" size="sm" onClick={() => void mark(lead, 'handled')}><CheckIcon /> Mark handled</Button>
                  ) : (
                    <Button variant="ghost" size="sm" onClick={() => void mark(lead, 'new')}>Mark new</Button>
                  )}
                  <ConfirmButton variant="ghost" size="icon" aria-label="Delete" title="Delete this message?" description="It is removed for good." onConfirm={() => remove(lead)}><Trash2Icon /></ConfirmButton>
                </span>
              </div>
            </div>
          ))
        )}
      </div>
    </div>
  )
}
