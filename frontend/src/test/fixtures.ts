import type { AnalyticsOverview, AuthUser, PurchaseDetail, PurchaseListItem } from '../api/types'

export const overviewFixture: AnalyticsOverview = {
  purchaseCount: 203,
  totalPurchaseAmount: '104513.48',
  averagePurchaseAmount: '514.84',
  totalDiscount: '2181.82',
  averageDiscount: '10.75',
  totalProductAmount: '106655.30',
  averageProductAmount: '106.34',
  totalQuantity: 1003,
  customerCount: 42,
}

export const purchaseRow: PurchaseListItem = {
  id: '4',
  referenceCode: 'DEMO-000001',
  customer: {
    id: '3',
    name: 'Ana Souza',
    email: 'ana.souza@example.com',
    cpf: '180.***.***-67',
  },
  amount: '23.66',
  discount: '1.24',
  purchasedAt: '2026-12-11T12:00:00+00:00',
  totalQuantity: 1,
  source: 'api',
}

export const purchaseDetail: PurchaseDetail = {
  ...purchaseRow,
  notes: 'Cliente solicitou nota simplificada.',
  items: [{ productName: 'Caderno universitário 200 folhas', quantity: 1, unitPrice: '24.90' }],
}

export const sessionUser: AuthUser = {
  id: '1',
  name: 'Ana Souza',
  email: 'ana.souza@example.test',
  roles: ['ROLE_USER'],
}

export const csrfTokens = {
  login: 'login-csrf-token',
  logout: 'logout-csrf-token',
}

export function isAuthMeUrl(url: string): boolean {
  return url === '/api/v1/auth/me'
}

export function jsonResponse(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}
