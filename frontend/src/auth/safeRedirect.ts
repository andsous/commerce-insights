const LOGIN_PATH = '/login'

function isAllowedPath(pathname: string): boolean {
  return pathname === '/' || pathname === '/compras' || /^\/compras\/\d+$/.test(pathname)
}

export function safeInternalPath(from: string | null | undefined): string {
  if (from == null || from === '') {
    return '/'
  }

  let value = from.trim()
  try {
    value = decodeURIComponent(value)
  } catch {
    return '/'
  }

  if (!value.startsWith('/') || value.startsWith('//') || value.startsWith('/\\')) {
    return '/'
  }

  if (value.includes('://') || value.includes('\\')) {
    return '/'
  }

  let url: URL
  try {
    url = new URL(value, 'https://commerce-insights.local')
  } catch {
    return '/'
  }

  if (url.username !== '' || url.password !== '' || url.host !== 'commerce-insights.local') {
    return '/'
  }

  if (url.pathname === LOGIN_PATH || url.pathname.startsWith(`${LOGIN_PATH}/`)) {
    return '/'
  }

  if (!isAllowedPath(url.pathname)) {
    return '/'
  }

  return `${url.pathname}${url.search}`
}

export function loginRedirect(pathname: string, search = ''): string {
  const from = `${pathname}${search}`
  if (pathname === LOGIN_PATH) {
    return LOGIN_PATH
  }

  return `${LOGIN_PATH}?from=${encodeURIComponent(from)}`
}
