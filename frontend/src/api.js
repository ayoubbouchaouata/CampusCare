const API_BASE = import.meta.env.VITE_API_URL || '/api/v1'

export function getToken() {
  return localStorage.getItem('campuscare_token')
}

export function setSession(token, user) {
  localStorage.setItem('campuscare_token', token)
  localStorage.setItem('campuscare_user', JSON.stringify(user))
}

export function clearSession() {
  localStorage.removeItem('campuscare_token')
  localStorage.removeItem('campuscare_user')
}

export function getSavedUser() {
  try {
    return JSON.parse(localStorage.getItem('campuscare_user') || 'null')
  } catch {
    return null
  }
}

export async function api(path, options = {}) {
  const headers = new Headers(options.headers || {})
  const token = getToken()
  if (token) headers.set('Authorization', `Bearer ${token}`)
  if (!(options.body instanceof FormData) && options.body !== undefined) {
    headers.set('Content-Type', 'application/json')
  }
  headers.set('Accept', 'application/json')

  const response = await fetch(`${API_BASE}${path}`, { ...options, headers })
  const contentType = response.headers.get('content-type') || ''
  const payload = contentType.includes('application/json') ? await response.json() : null

  if (!response.ok) {
    if (response.status === 401) clearSession()
    const validation = payload?.errors ? Object.values(payload.errors).flat().join(' ') : ''
    throw new Error(validation || payload?.message || `Erreur HTTP ${response.status}`)
  }
  return payload
}
