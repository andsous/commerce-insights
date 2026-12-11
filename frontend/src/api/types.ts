export type HealthResponse = {
  status: string
}

export type ApiErrorBody = {
  message?: string
  violations?: { field: string; message: string }[]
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

export type PurchaseListResponse = {
  data: PurchaseListItem[]
  pagination: Pagination
}

export type PurchaseItem = {
  productName: string
  quantity: number
  unitPrice: string
}

export type PurchaseDetail = {
  id: string
  referenceCode: string
  amount: string
  discount: string
  purchasedAt: string
  notes: string | null
  source: string
  customer: PurchaseCustomer
  items: PurchaseItem[]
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
