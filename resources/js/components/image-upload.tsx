import { ImageIcon, Trash2Icon, UploadIcon } from 'lucide-react'
import { useRef, useState } from 'react'

import { Button } from '@/components/ui/button'
import { ApiError, assetUrl, upload } from '@/lib/api'

interface Stored {
  path: string
  width: number
  height: number
}

// A picture's shape and size, read in the browser, so a wrong file is refused before it is uploaded.
function checkRatio(file: File, ratio: '16:9'): Promise<string | null> {
  return new Promise((resolve) => {
    const url = URL.createObjectURL(file)
    const img = new Image()
    img.onload = () => {
      URL.revokeObjectURL(url)
      const { naturalWidth: w, naturalHeight: h } = img
      const target = 16 / 9
      if (Math.abs(w / h - target) / target > 0.02) resolve(`Use a ${ratio} image, for example 1920×1080. This one is ${w}×${h}.`)
      else if (w < 1280) resolve(`The image is too small: use at least 1280×720 so it stays sharp. This one is ${w}×${h}.`)
      else resolve(null)
    }
    img.onerror = () => {
      URL.revokeObjectURL(url)
      resolve(null) // the server reports unreadable files
    }
    img.src = url
  })
}

// One image, stored via POST /admin/uploads; the value is the stored path.
// With `ratio` the picture must have that shape (checked here and again on the server).
export function ImageUpload({
  value,
  onChange,
  aspect = 'aspect-video',
  ratio,
}: {
  value: string
  onChange: (path: string) => void
  aspect?: string
  ratio?: '16:9'
}) {
  const input = useRef<HTMLInputElement>(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const pick = async (file: File | undefined) => {
    if (!file) return
    setBusy(true)
    setError(null)
    try {
      if (ratio) {
        const problem = await checkRatio(file, ratio)
        if (problem) {
          setError(problem)
          return
        }
      }
      const form = new FormData()
      form.append('file', file)
      if (ratio) form.append('ratio', ratio)
      const stored = await upload<Stored>('/admin/uploads', form)
      onChange(stored.path)
    } catch (err) {
      setError(err instanceof ApiError ? (err.fieldError('file') ?? err.message) : 'Upload failed.')
    } finally {
      setBusy(false)
      if (input.current) input.current.value = ''
    }
  }

  return (
    <div className="grid gap-2">
      <div className={`bg-muted relative w-full max-w-md overflow-hidden rounded-md border ${aspect}`}>
        {value ? (
          <img src={assetUrl(value)} alt="" className="size-full object-cover" />
        ) : (
          <div className="text-muted-foreground flex size-full items-center justify-center">
            <ImageIcon className="size-8" />
          </div>
        )}
      </div>
      <div className="flex gap-2">
        <input ref={input} type="file" accept="image/*" hidden onChange={(e) => void pick(e.target.files?.[0])} />
        <Button type="button" variant="outline" size="sm" disabled={busy} onClick={() => input.current?.click()}>
          <UploadIcon /> {busy ? 'Uploading…' : value ? 'Replace' : 'Upload'}
        </Button>
        {value && (
          <Button type="button" variant="ghost" size="sm" onClick={() => onChange('')}>
            <Trash2Icon /> Remove
          </Button>
        )}
      </div>
      {ratio && !error && <p className="text-muted-foreground text-xs">{ratio} picture, at least 1280×720 (1920×1080 is ideal).</p>}
      {error && <p className="text-destructive text-sm">{error}</p>}
    </div>
  )
}
