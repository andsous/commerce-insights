import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { jsonResponse, purchaseRow } from '../test/fixtures'
import { withAuthenticatedSession } from '../test/authFetch'
import { renderWithApp } from '../test/render'

function stubPurchases(total = 1, data = [purchaseRow]) {
  vi.stubGlobal(
    'fetch',
    vi.fn(
      withAuthenticatedSession(async (input) => {
      const url = String(input)
      if (url.startsWith('/api/v1/purchases?') || url === '/api/v1/purchases') {
        return jsonResponse({
          data,
          pagination: { page: 1, limit: 20, total, totalPages: Math.max(1, Math.ceil(total / 20)) },
        })
      }

      return jsonResponse({ message: 'not found' }, 404)
      }),
    ),
  )
}

describe('PurchasesPage', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('writes filters to the URL and resets the page', async () => {
    stubPurchases()
    const user = userEvent.setup()
    renderWithApp('/compras?page=3')

    await screen.findByText('DEMO-000001')
    await user.type(screen.getByLabelText('Referência'), 'DEMO-000001')
    await user.click(screen.getByRole('button', { name: 'Aplicar filtros' }))

    await waitFor(() => {
      expect(screen.getByLabelText('Referência')).toHaveValue('DEMO-000001')
    })

    const calls = vi.mocked(fetch).mock.calls.map(([request]) => String(request))
    expect(calls.some((url) => url.includes('referenceCode=DEMO-000001'))).toBe(true)
    expect(calls.some((url) => url.includes('page=3') && url.includes('referenceCode'))).toBe(false)
  })

  it('shows empty and error states with retry', async () => {
    const fetchMock = vi.fn(
      withAuthenticatedSession(async (input) => {
      const url = String(input)
        if (url.startsWith('/api/v1/purchases')) {
          return jsonResponse({ message: 'Falha ao consultar o backend.' }, 500)
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )
    vi.stubGlobal('fetch', fetchMock)
    const user = userEvent.setup()
    renderWithApp('/compras')

    expect(await screen.findByRole('alert')).toHaveTextContent('Falha ao consultar o backend.')
    fetchMock.mockResolvedValueOnce(
      jsonResponse({
        data: [],
        pagination: { page: 1, limit: 20, total: 0, totalPages: 1 },
      }),
    )
    await user.click(screen.getByRole('button', { name: 'Tentar novamente' }))
    expect(await screen.findByText('Nenhuma compra encontrada.')).toBeInTheDocument()
  })

  it('navigates to the purchase detail', async () => {
    stubPurchases()
    vi.mocked(fetch).mockImplementation(
      withAuthenticatedSession(async (input) => {
      const url = String(input)
      if (url === '/api/v1/purchases/4') {
        return jsonResponse({
          ...purchaseRow,
          notes: 'Cliente solicitou nota simplificada.',
          items: [{ productName: 'Caderno universitário 200 folhas', quantity: 1, unitPrice: '24.90' }],
        })
      }

      return jsonResponse({
        data: [purchaseRow],
        pagination: { page: 1, limit: 20, total: 1, totalPages: 1 },
      })
      }),
    )

    const user = userEvent.setup()
    renderWithApp('/compras?referenceCode=DEMO-000001')
    await user.click(await screen.findByRole('link', { name: 'Visualizar' }))
    expect(await screen.findByText('Caderno universitário 200 folhas')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Voltar para compras' })).toHaveAttribute(
      'href',
      '/compras?referenceCode=DEMO-000001',
    )
  })
})
