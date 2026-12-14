import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { jsonResponse, overviewFixture } from '../test/fixtures'
import { withAuthenticatedSession } from '../test/authFetch'
import { renderWithApp } from '../test/render'

function stubDashboard(options?: { failOverview?: boolean }) {
  vi.stubGlobal(
    'fetch',
    vi.fn(
      withAuthenticatedSession(async (input) => {
      const url = String(input)
      if (url.includes('/analytics/overview')) {
        if (options?.failOverview) {
          return jsonResponse({ message: 'Falha ao consultar o backend.' }, 500)
        }

        return jsonResponse(overviewFixture)
      }

      if (url.includes('/analytics/timeline')) {
        return jsonResponse({ data: [] })
      }

      if (url.includes('/analytics/customers')) {
        return jsonResponse({
          data: [],
          pagination: { page: 1, limit: 10, total: 0, totalPages: 1 },
        })
      }

      if (url.includes('/analytics/products')) {
        return jsonResponse({
          data: [],
          pagination: { page: 1, limit: 10, total: 0, totalPages: 1 },
        })
      }

      return jsonResponse({ message: 'not found' }, 404)
      }),
    ),
  )
}

describe('DashboardPage', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('renders indicators after loading', async () => {
    stubDashboard()
    renderWithApp('/')
    expect(await screen.findByText('Clientes únicos')).toBeInTheDocument()
    expect(screen.getAllByText('Valor líquido das compras').length).toBeGreaterThan(0)
  })

  it('allows retrying a failed overview request', async () => {
    stubDashboard({ failOverview: true })
    const user = userEvent.setup()
    renderWithApp('/')

    expect(await screen.findByRole('alert')).toHaveTextContent('Falha ao consultar o backend.')
    vi.mocked(fetch).mockImplementation(
      withAuthenticatedSession(async (input) => {
      const url = String(input)
      if (url.includes('/analytics/overview')) {
        return jsonResponse(overviewFixture)
      }

      if (url.includes('/analytics/timeline')) {
        return jsonResponse({ data: [] })
      }

      return jsonResponse({
        data: [],
        pagination: { page: 1, limit: 10, total: 0, totalPages: 1 },
      })
      }),
    )

    await user.click(screen.getByRole('button', { name: 'Tentar novamente' }))
    expect(await screen.findByText('Clientes únicos')).toBeInTheDocument()
  })
})
