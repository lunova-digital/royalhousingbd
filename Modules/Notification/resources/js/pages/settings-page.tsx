import { SendIcon } from 'lucide-react'
import { useEffect, useState } from 'react'

import { Field } from '@/components/field'
import { PageHeader } from '@/components/page-header'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Switch } from '@/components/ui/switch'
import { api, ApiError } from '@/lib/api'

import { SmtpCard } from '../smtp-card'
import type { Rule } from '../types'

type Loaded = { rules: Rule[]; default_recipient: string; mailer: string }

// For each thing that can happen on the site: keep it in the inbox, email it, and say who gets the email.
export function SettingsPage() {
  const [data, setData] = useState<Loaded | null>(null)
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [message, setMessage] = useState<{ text: string; ok: boolean } | null>(null)
  const [busy, setBusy] = useState(false)
  const [testing, setTesting] = useState<string | null>(null)

  useEffect(() => {
    api<Loaded>('/admin/notifications/rules')
      .then(setData)
      .catch(() => setMessage({ text: 'Could not load the settings.', ok: false }))
  }, [])

  if (!data) return message ? <Alert variant="destructive">{message.text}</Alert> : <p className="text-muted-foreground text-sm">Loading…</p>

  const change = (event: string, patch: Partial<Rule>) =>
    setData((d) => d && { ...d, rules: d.rules.map((r) => (r.event === event ? { ...r, ...patch } : r)) })

  const save = async () => {
    setBusy(true)
    setErrors({})
    setMessage(null)
    try {
      setData(await api<Loaded>('/admin/notifications/rules', { method: 'PUT', body: JSON.stringify({ rules: data.rules }) }))
      setMessage({ text: 'Saved.', ok: true })
    } catch (err) {
      if (err instanceof ApiError && err.status === 422) setErrors(err.fieldErrors())
      setMessage({ text: err instanceof ApiError ? err.message : 'Could not save.', ok: false })
    } finally {
      setBusy(false)
    }
  }

  const test = async (event: string) => {
    setTesting(event)
    setMessage(null)
    try {
      // Test what is on screen, not only what was saved before.
      await api('/admin/notifications/rules', { method: 'PUT', body: JSON.stringify({ rules: data.rules }) })
      const result = await api<{ message: string }>(`/admin/notifications/rules/${event}/test`, { method: 'POST' })
      setMessage({ text: result.message, ok: true })
    } catch (err) {
      setMessage({ text: err instanceof ApiError ? err.message : 'The test failed.', ok: false })
    } finally {
      setTesting(null)
    }
  }

  return (
    <div className="grid gap-6">
      <PageHeader
        title="Notification settings"
        description="Choose what you are told about. The inbox keeps every event you leave on; the email goes out in the background."
        actions={<Button onClick={() => void save()} disabled={busy}>{busy ? 'Saving…' : 'Save'}</Button>}
      />
      {message && <Alert variant={message.ok ? 'success' : 'destructive'}>{message.text}</Alert>}
      {data.mailer === 'log' && (
        <Alert variant="destructive">No email server is set up yet, so emails are only written to a log and not delivered. Fill in the Email server card below.</Alert>
      )}
      <SmtpCard
        defaultTo={data.default_recipient}
        onSaved={() => void api<Loaded>('/admin/notifications/rules').then((fresh) => setData((d) => d && { ...d, mailer: fresh.mailer }))}
      />

      {data.rules.map((rule) => (
        <Card key={rule.event}>
          <CardHeader>
            <CardTitle>{rule.label}</CardTitle>
            <CardDescription>{rule.hint}</CardDescription>
          </CardHeader>
          <CardContent className="grid gap-4">
            <div className="flex flex-wrap gap-6">
              <label className="flex items-center gap-3 text-sm font-medium">
                <Switch checked={rule.inbox_enabled} onCheckedChange={(on) => change(rule.event, { inbox_enabled: on })} /> Keep in the inbox
              </label>
              <label className="flex items-center gap-3 text-sm font-medium">
                <Switch checked={rule.email_enabled} onCheckedChange={(on) => change(rule.event, { email_enabled: on })} /> Send an email
              </label>
            </div>
            {rule.email_enabled && (
              <div className="flex flex-wrap items-end gap-3">
                <Field
                  className="min-w-64 flex-1"
                  id={`rec-${rule.event}`}
                  label="Send to"
                  hint={data.default_recipient ? `Separate addresses with commas. Empty = ${data.default_recipient} (the contact email).` : 'Separate addresses with commas. Empty = the contact email under Settings.'}
                  error={errors[`rules.${data.rules.indexOf(rule)}.recipients`]}
                >
                  <Input id={`rec-${rule.event}`} value={rule.recipients} placeholder={data.default_recipient} onChange={(e) => change(rule.event, { recipients: e.target.value })} />
                </Field>
                <Button type="button" variant="outline" disabled={testing !== null} onClick={() => void test(rule.event)}><SendIcon /> {testing === rule.event ? 'Sending…' : 'Send a test'}</Button>
              </div>
            )}
          </CardContent>
        </Card>
      ))}
    </div>
  )
}
