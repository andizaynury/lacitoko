async function request<T>(method: string, path: string, body?: any): Promise<T> {
  const headers: Record<string,string> = { 'X-Requested-With': 'XMLHttpRequest' }
  let payload: BodyInit | undefined
  if (body instanceof FormData) payload = body
  else if (body !== undefined) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body) }

  const res = await fetch(path, { method, credentials: 'include', headers, body: payload })
  const data = await res.json().catch(() => ({}))
  if (!res.ok || data.success === false) {
    const msg = data.message || `HTTP ${res.status}`
    throw new Error(msg)
  }
  return data.data as T
}

export const api = {
  get:  <T>(p: string) => request<T>('GET', p),
  post: <T>(p: string, b?: any) => request<T>('POST', p, b),
  patch:<T>(p: string, b?: any) => request<T>('PATCH', p, b),
  del:  <T>(p: string) => request<T>('DELETE', p)
}