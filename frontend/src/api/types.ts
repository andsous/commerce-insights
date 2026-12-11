export type HealthResponse = {
  status: string
}

export type ApiErrorBody = {
  message?: string
  violations?: { field: string; message: string }[]
}

export type AuthUser = {
  id: string
  name: string
  email: string
  roles: string[]
}

export type CsrfTokens = {
  login: string
  logout: string
}

export type Pagination = {
  page: number
  limit: number
  total: number
  totalPages: number
}

export type PurchaseCustomer = {
  id: string
  name: string
  email: string
  cpf: string
}

export type PurchaseListItem = {
  id: string
  referenceCode: string
  customer: PurchaseCustomer
  amount: string
  discount: string
  purchasedAt: string
  totalQuantity: number
  source: string
}

export type PurchaseItem = {
  productName: string
  quantity: number
  unitPrice: string
}

export type PurchaseDetail = PurchaseListItem & {
  notes: string | null
  items: PurchaseItem[]
}

export type PurchaseListResponse = {
  data: PurchaseListItem[]
  pagination: Pagination
}

export type AnalyticsTimelinePoint = {
  date: string
  purchaseCount: number
  totalPurchaseAmount: string
  totalDiscount: string
}

export type AnalyticsOverview = {
  purchaseCount: number
  totalPurchaseAmount: string
  averagePurchaseAmount: string
  totalDiscount: string
  averageDiscount: string
  totalProductAmount: string
  averageProductAmount: string
  totalQuantity: number
  customerCount: number
}

export type AnalyticsCustomerRow = {
  customerId: string
  customerName: string
  purchaseCount: number
  totalPurchaseAmount: string
  averagePurchaseAmount: string
}

export type AnalyticsProductRow = {
  productId: string
  productName: string
  purchaseCount: number
  totalQuantity: number
  totalPurchaseAmount: string
  averagePurchaseAmount: string
}

export type AnalyticsListResponse<T> = {
  data: T[]
  pagination: Pagination
}

export type AnalyticsTimelineResponse = {
  data: AnalyticsTimelinePoint[]
}
