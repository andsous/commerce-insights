export const SORT_FIELDS = ['purchasedAt', 'amount', 'id', 'referenceCode'] as const

export type SortField = (typeof SORT_FIELDS)[number]

export type PurchaseQuery = {
  referenceCode: string
  customerName: string
  customerEmail: string
  customerCpf: string
  dateFrom: string
  dateTo: string
  amountMin: string
  amountMax: string
  page: number
  limit: 20 | 50 | 100
  sortField: SortField
  sortDirection: 'ASC' | 'DESC'
}

const EMPTY: PurchaseQuery = {
  referenceCode: '',
  customerName: '',
  customerEmail: '',
  customerCpf: '',
  dateFrom: '',
  dateTo: '',
  amountMin: '',
  amountMax: '',
  page: 1,
  limit: 20,
  sortField: 'purchasedAt',
  sortDirection: 'DESC',
}

const FILTER_KEYS = [
  'referenceCode',
  'customerName',
  'customerEmail',
  'customerCpf',
  'dateFrom',
  'dateTo',
  'amountMin',
  'amountMax',
] as const

export function emptyPurchaseQuery(): PurchaseQuery {
  return { ...EMPTY }
}

export function parsePurchaseQuery(search: URLSearchParams): PurchaseQuery {
  const limitRaw = search.get('limit')
  const limit: 20 | 50 | 100 = limitRaw === '50' ? 50 : limitRaw === '100' ? 100 : 20
  const pageRaw = Number(search.get('page') ?? '1')
  const sortRaw = search.get('sort') ?? 'purchasedAt:DESC'
  const parsedSort = parseSort(sortRaw)

  return {
    referenceCode: search.get('referenceCode') ?? '',
    customerName: search.get('customerName') ?? '',
    customerEmail: search.get('customerEmail') ?? '',
    customerCpf: search.get('customerCpf') ?? '',
    dateFrom: search.get('dateFrom') ?? '',
    dateTo: search.get('dateTo') ?? '',
    amountMin: search.get('amountMin') ?? '',
    amountMax: search.get('amountMax') ?? '',
    page: Number.isInteger(pageRaw) && pageRaw >= 1 ? pageRaw : 1,
    limit,
    sortField: parsedSort.field,
    sortDirection: parsedSort.direction,
  }
}

export function serializePurchaseQuery(query: PurchaseQuery): URLSearchParams {
  const params = new URLSearchParams()

  for (const key of FILTER_KEYS) {
    const value = query[key].trim()
    if (value !== '') {
      params.set(key, value)
    }
  }

  if (query.page > 1) {
    params.set('page', String(query.page))
  }

  if (query.limit !== 20) {
    params.set('limit', String(query.limit))
  }

  if (query.sortField !== 'purchasedAt' || query.sortDirection !== 'DESC') {
    params.set('sort', `${query.sortField}:${query.sortDirection}`)
  }

  return params
}

export function purchaseSearchString(query: PurchaseQuery): string {
  return serializePurchaseQuery(query).toString()
}

export function activeFilterCount(query: PurchaseQuery): number {
  return FILTER_KEYS.filter((key) => query[key].trim() !== '').length
}

export function hasComplementaryFilters(query: PurchaseQuery): boolean {
  return query.customerEmail !== '' || query.customerCpf !== '' || query.amountMin !== '' || query.amountMax !== ''
}

function isSortField(value: string): value is SortField {
  return (SORT_FIELDS as readonly string[]).includes(value)
}

function parseSort(value: string): { field: SortField; direction: 'ASC' | 'DESC' } {
  let field = value
  let direction: 'ASC' | 'DESC' = 'DESC'

  if (field.startsWith('-')) {
    field = field.slice(1)
    direction = 'DESC'
  } else if (field.includes(':')) {
    const [rawField, rawDirection] = field.split(':', 2)
    field = rawField
    direction = rawDirection === 'ASC' ? 'ASC' : 'DESC'
  }

  if (isSortField(field)) {
    return { field, direction }
  }

  return { field: 'purchasedAt', direction: 'DESC' }
}
