import { SendIcon } from 'lucide-react'
import { useEffect, useState } from 'react'

import { Field } from '@/components/field'
import { Alert } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { NativeSelect } from '@/components/ui/native-select'
import { Switch } from '@/components/ui/switch'
import { api, ApiError } from '@/lib/api'

type Smtp = {
  enabled: boolean
  host: string
  port: number
  encryption: 'tls' | 'ssl' | 'none'
  username: string
  has_password: boolean
  from_address: string
  from_name: string
}

const PORTS = { tls: 587, ssl: 465, none: 25 } as const

// The email server the site sends through. Saved here, it replaces whatever the server's .env says,
// so the owner can set it up (and fix it) without touching any file.
export function SmtpCard({ defaultTo, onSaved }: { defaultTo: string; onSaved: () => void }) {
  const [smtp, setSmtp] = useState<Smtp | null>(null)
  const [password, setPassword] = useState('')
  const [clearPassword, setClearPassword] = useState(false)
  const [to, setTo] = useState(defaultTo)
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [message, setMessage] = useState<{ text: string; ok: boolean } | null>(null)
  const [busy, setBusy] = useState<'save' | 'test' | null>(null)

  useEffect(() => {
    api<{ smtp: Smtp }>('/admin/notifications/smtp')
      .then((data) => setSmtp(data.smtp))
      .catch(() => setMessage({ text: 'Could not load the email server settings.', ok: false }))
  }, [])

  useEffect(() => setTo((current) => current || defaultTo), [defaultTo])

  if (!smtp) return message ? <Alert variant="destructive">{message.text}</Alert> : null

  const set = <K extends keyof Smtp>(key: K, value: Smtp[K]) => setSmtp((s) => s && { ...s, [key]: value })
  const body = () => ({ ...smtp, password, clear_password: clearPassword })

  const fail = (err: unknown, fallback: string) => {
    if (err instanceof ApiError && err.status === 422) setErrors(err.fieldErrors())
    setMessage({ text: err instanceof ApiError ? err.message : fallback, ok: false })
  }

  const save = async () => {
    setBusy('save')
    setErrors({})
    setMessage(null)
    try {
      const data = await api<{ smtp: Smtp }>('/admin/notifications/smtp', { method: 'PUT', body: JSON.stringify(body()) })
      setSmtp(data.smtp)
      setPassword('')
      setClearPassword(false)
      setMessage({ text: data.smtp.enabled ? 'Saved. The site now sends email through this server.' : 'Saved. This server is switched off, so the server’s own email setting is used.', ok: true })
      onSaved()
    } catch (err) {
      fail(err, 'Could not save.')
    } finally {
      setBusy(null)
    }
  }

  const test = async () => {
    setBusy('test')
    setErrors({})
    setMessage(null)
    try {
      const data = await api<{ message: string }>('/admin/notifications/smtp/test', { method: 'POST', body: JSON.stringify({ ...body(), to }) })
      setMessage({ text: data.message, ok: true })
    } catch (err) {
      fail(err, 'The test failed.')
    } finally {
      setBusy(null)
    }
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>Email server (SMTP)</CardTitle>
        <CardDescription>
          The mailbox the site sends from. Use the details from your hosting or email provider. On cPanel hosting create an address under <em>Email Accounts</em>, then use <em>Connect Devices</em> for the host and port (usually <code>mail.yourdomain.com</code>, port 465 with SSL/TLS).
        </CardDescription>
      </CardHeader>
      <CardContent className="grid gap-4">
        {message && <Alert variant={message.ok ? 'success' : 'destructive'}>{message.text}</Alert>}
        <label className="flex items-center gap-3 text-sm font-medium">
          <Switch checked={smtp.enabled} onCheckedChange={(on) => set('enabled', on)} /> {smtp.enabled ? 'Send email through this server' : 'Off: the server’s own setting is used'}
        </label>
        <div className="grid gap-4 sm:grid-cols-3">
          <Field className="sm:col-span-2" id="smtp-host" label="Host" error={errors.host} hint="For example mail.yourdomain.com or smtp.gmail.com">
            <Input id="smtp-host" value={smtp.host} placeholder="mail.yourdomain.com" onChange={(e) => set('host', e.target.value.trim())} />
          </Field>
          <Field id="smtp-enc" label="Security" error={errors.encryption}>
            <NativeSelect
              id="smtp-enc"
              value={smtp.encryption}
              onChange={(e) => {
                const encryption = e.target.value as Smtp['encryption']
                setSmtp((s) => s && { ...s, encryption, port: Object.values(PORTS).includes(s.port as 25 | 465 | 587) ? PORTS[encryption] : s.port })
              }}
            >
              <option value="ssl">SSL/TLS (port 465)</option>
              <option value="tls">STARTTLS (port 587)</option>
              <option value="none">None (port 25)</option>
            </NativeSelect>
          </Field>
          <Field id="smtp-port" label="Port" error={errors.port}>
            <Input id="smtp-port" type="number" min={1} max={65535} value={smtp.port} onChange={(e) => set('port', Number(e.target.value))} />
          </Field>
          <Field id="smtp-user" label="Username" error={errors.username} hint="Usually the full email address">
            <Input id="smtp-user" autoComplete="off" value={smtp.username} onChange={(e) => set('username', e.target.value)} />
          </Field>
          <Field id="smtp-pass" label="Password" error={errors.password} hint={smtp.has_password && !clearPassword ? 'A password is saved. Leave empty to keep it.' : undefined}>
            <Input id="smtp-pass" type="password" autoComplete="new-password" value={password} placeholder={smtp.has_password && !clearPassword ? '••••••••' : ''} onChange={(e) => setPassword(e.target.value)} />
          </Field>
          <Field id="smtp-from" label="Send from (address)" error={errors.from_address}>
            <Input id="smtp-from" type="email" value={smtp.from_address} placeholder="info@yourdomain.com" onChange={(e) => set('from_address', e.target.value)} />
          </Field>
          <Field id="smtp-name" label="Send from (name)" error={errors.from_name}>
            <Input id="smtp-name" value={smtp.from_name} placeholder="Royal Housing BD" onChange={(e) => set('from_name', e.target.value)} />
          </Field>
        </div>
        {smtp.has_password && (
          <label className="text-muted-foreground flex items-center gap-2 text-xs">
            <input type="checkbox" checked={clearPassword} onChange={(e) => setClearPassword(e.target.checked)} /> Remove the saved password (for a server that needs none)
          </label>
        )}
        <div className="flex flex-wrap items-end gap-3 border-t pt-4">
          <Field className="min-w-64 flex-1" id="smtp-to" label="Send a test to" error={errors.to} hint="Sent with the values above, before you save.">
            <Input id="smtp-to" type="email" value={to} placeholder="you@example.com" onChange={(e) => setTo(e.target.value)} />
          </Field>
          <Button type="button" variant="outline" disabled={busy !== null || !to || !smtp.host} onClick={() => void test()}><SendIcon /> {busy === 'test' ? 'Sending…' : 'Send test'}</Button>
          <Button type="button" disabled={busy !== null} onClick={() => void save()}>{busy === 'save' ? 'Saving…' : 'Save email server'}</Button>
        </div>
      </CardContent>
    </Card>
  )
}
