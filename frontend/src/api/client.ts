import type {
  AnalyticsCustomerRow,
  AnalyticsListResponse,
  AnalyticsOverview,
  AnalyticsProductRow,
  AnalyticsTimelineResponse,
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

export async function apiGet<T>(path: string, signal?: AbortSignal): Promise<T> {
  let response: Response

  try {
    response = await fetch(path, {
      method: 'GET',
      headers: { Accept: 'application/json' },
      signal,
    })
  } catch (error) {
    if (error instanceof DOMException && error.name === 'AbortError') {
      throw error
    }

    throw new ApiError(0, 'Falha de comunicação com o backend.')
  }

  if (!response.ok) {
    throw new ApiError(response.status, await parseError(response))
  }

  return (await response.json()) as T
}

export function fetchHealth(signal?: AbortSignal) {
  return apiGet<HealthResponse>('/api/health', signal)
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
