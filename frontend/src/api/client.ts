import type {
  AnalyticsCustomerRow,
  AnalyticsListResponse,
  AnalyticsOverview,
  AnalyticsProductRow,
  AnalyticsTimelineResponse,
  AuthUser,
  CsrfTokens,
  HealthResponse,
  PurchaseDetail,
  PurchaseListResponse,
} from './types'

export class ApiError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.name = 'ApiError'
    this.status = status
  }
}

const jsonHeaders = {
  Accept: 'application/json',
} as const

let sessionExpiredHandler: (() => void) | null = null

export function registerSessionExpiredHandler(handler: () => void): () => void {
  sessionExpiredHandler = handler

  return () => {
    if (sessionExpiredHandler === handler) {
      sessionExpiredHandler = null
    }
  }
}

function notifyCommercialUnauthorized(path: string, status: number): void {
  if (status !== 401) {
    return
  }

  if (path.startsWith('/api/v1/auth/')) {
    return
  }

  sessionExpiredHandler?.()
}

async function parseError(response: Response): Promise<string> {
  try {
    const body = (await response.json()) as { message?: string }
    if (typeof body.message === 'string' && body.message !== '') {
      return body.message
    }
  } catch {
    // The response is not JSON; keep the generic message.
  }

  return 'Falha ao consultar o backend.'
}

async function request<T>(path: string, init: RequestInit): Promise<T | null> {
  let response: Response

  try {
    response = await fetch(path, {
      ...init,
      credentials: 'same-origin',
      cache: 'no-store',
      headers: {
        ...jsonHeaders,
        ...init.headers,
      },
    })
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw error
    }

    throw new ApiError(0, 'Falha de comunicação com o backend.')
  }

  if (!response.ok) {
    notifyCommercialUnauthorized(path, response.status)
    throw new ApiError(response.status, await parseError(response))
  }

  if (response.status === 204) {
    return null
  }

  return (await response.json()) as T
}

export async function apiGet<T>(path: string, signal?: AbortSignal): Promise<T> {
  const result = await request<T>(path, { method: 'GET', signal })
  if (result === null) {
    throw new ApiError(0, 'Falha ao consultar o backend.')
  }

  return result
}

export async function apiPost<T>(path: string, body: unknown, signal?: AbortSignal): Promise<T | null> {
  return request<T>(path, {
    method: 'POST',
    signal,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(body),
  })
}

export function fetchHealth(signal?: AbortSignal) {
  return apiGet<HealthResponse>('/api/health', signal)
}

export function fetchCsrfTokens(signal?: AbortSignal) {
  return apiGet<CsrfTokens>('/api/v1/auth/csrf', signal)
}

export function fetchCurrentUser(signal?: AbortSignal) {
  return apiGet<AuthUser>('/api/v1/auth/me', signal)
}

export async function loginWithPassword(
  email: string,
  password: string,
  csrfToken: string,
  signal?: AbortSignal,
): Promise<AuthUser> {
  const user = await apiPost<AuthUser>(
    '/api/v1/auth/login',
    { email, password, _csrf_token: csrfToken },
    signal,
  )

  if (user === null) {
    throw new ApiError(0, 'Falha de comunicação com o backend.')
  }

  return user
}

export async function logoutCurrentUser(csrfToken: string, signal?: AbortSignal): Promise<void> {
  await apiPost<null>('/api/v1/auth/logout', { _csrf_token: csrfToken }, signal)
}

export function fetchPurchases(signal?: AbortSignal, search = '') {
  const suffix = search === '' ? '' : `?${search}`
  return apiGet<PurchaseListResponse>(`/api/v1/purchases${suffix}`, signal)
}

export function fetchPurchase(id: string, signal?: AbortSignal) {
  return apiGet<PurchaseDetail>(`/api/v1/purchases/${id}`, signal)
}

export function fetchAnalyticsOverview(search: string, signal?: AbortSignal) {
  return apiGet<AnalyticsOverview>(`/api/v1/analytics/overview?${search}`, signal)
}

export function fetchAnalyticsCustomers(search: string, signal?: AbortSignal) {
  return apiGet<AnalyticsListResponse<AnalyticsCustomerRow>>(`/api/v1/analytics/customers?${search}`, signal)
}

export function fetchAnalyticsProducts(search: string, signal?: AbortSignal) {
  return apiGet<AnalyticsListResponse<AnalyticsProductRow>>(`/api/v1/analytics/products?${search}`, signal)
}

export function fetchAnalyticsTimeline(search: string, signal?: AbortSignal) {
  return apiGet<AnalyticsTimelineResponse>(`/api/v1/analytics/timeline?${search}`, signal)
}
