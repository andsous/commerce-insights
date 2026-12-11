import { screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { jsonResponse, purchaseDetail } from '../test/fixtures'
import { withAuthenticatedSession } from '../test/authFetch'
import { renderWithApp } from '../test/render'

describe('PurchaseDetailPage', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('keeps listing filters on the back link', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(withAuthenticatedSession(async (input) => {
        const url = String(input)
        if (url === '/api/v1/purchases/4') {
          return jsonResponse(purchaseDetail)
        }

        return jsonResponse({ message: 'not found' }, 404)
      })),
    )

    renderWithApp('/compras/4?customerName=Ana&dateFrom=2026-09-13')
    expect(await screen.findByText('DEMO-000001')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Voltar para compras' })).toHaveAttribute(
      'href',
      '/compras?customerName=Ana&dateFrom=2026-09-13',
    )
  })
})
