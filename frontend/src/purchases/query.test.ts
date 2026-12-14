import { describe, expect, it } from 'vitest'
import {
  emptyPurchaseQuery,
  parsePurchaseQuery,
  serializePurchaseQuery,
} from './query'

describe('purchase query serialization', () => {
  it('serializes the eight filters and omits defaults', () => {
    const params = serializePurchaseQuery({
      ...emptyPurchaseQuery(),
      referenceCode: 'DEMO-000001',
      customerName: 'Ana Souza',
      customerEmail: 'ana.souza@example.com',
      customerCpf: '18000000067',
      dateFrom: '2026-09-13',
      dateTo: '2026-12-11',
      amountMin: '10.00',
      amountMax: '500.00',
    })

    expect(params.get('referenceCode')).toBe('DEMO-000001')
    expect(params.get('customerName')).toBe('Ana Souza')
    expect(params.get('customerEmail')).toBe('ana.souza@example.com')
    expect(params.get('customerCpf')).toBe('18000000067')
    expect(params.get('dateFrom')).toBe('2026-09-13')
    expect(params.get('dateTo')).toBe('2026-12-11')
    expect(params.get('amountMin')).toBe('10.00')
    expect(params.get('amountMax')).toBe('500.00')
    expect(params.toString().split('&')).toHaveLength(8)
  })

  it('preserves filters from the URL and drops page 1', () => {
    const parsed = parsePurchaseQuery(
      new URLSearchParams(
        'referenceCode=WC-16&customerName=Bruno&page=3&limit=50&sort=amount:ASC&dateFrom=2026-12-01',
      ),
    )

    expect(parsed.page).toBe(3)
    expect(parsed.limit).toBe(50)
    expect(parsed.sortField).toBe('amount')
    expect(parsed.sortDirection).toBe('ASC')
    expect(parsed.referenceCode).toBe('WC-16')

    const next = serializePurchaseQuery({ ...parsed, page: 1 })
    expect(next.get('page')).toBeNull()
    expect(next.get('referenceCode')).toBe('WC-16')
    expect(next.get('limit')).toBe('50')
  })
})
