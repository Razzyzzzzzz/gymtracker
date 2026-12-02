const BASE = (import.meta.env.VITE_API_URL as string) || 'http://localhost/fittrack/backend'
export async function api<T = any>(path: string, opts: { method?: string; body?: unknown } = {}): Promise<T> {
  const token = localStorage.getItem('ft_token')
  const r = await fetch(`${BASE}/api${path}`, {
    method: opts.method || 'GET',
    headers: { 'Content-Type': 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}) },
    body: opts.body ? JSON.stringify(opts.body) : undefined,
  })
  const d = await r.json().catch(() => ({}))
  if (r.status === 401 && token) { localStorage.removeItem('ft_token'); location.href = '/login' }
  if (!r.ok) throw new Error(d.error || 'Request failed')
  return d
}
