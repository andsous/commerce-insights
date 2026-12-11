import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { csrfTokens, jsonResponse, overviewFixture, sessionUser } from '../test/fixtures'
import { renderWithApp } from '../test/render'

function overviewOk() {
  return jsonResponse(overviewFixture)
}

describe('LoginPage', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('sends anonymous users to login and restores the original route after success', async () => {
    const user = userEvent.setup()
    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const url = String(input)
        if (url === '/api/v1/auth/me') {
          return jsonResponse({ message: 'Não autorizado.' }, 401)
        }

        if (url === '/api/v1/auth/csrf') {
          return jsonResponse(csrfTokens)
        }

        if (url === '/api/v1/auth/login') {
          const body = JSON.parse(String(init?.body ?? '{}')) as { email?: string; _csrf_token?: string }
          expect(body.email).toBe('ana.souza@example.test')
          expect(body._csrf_token).toBe(csrfTokens.login)
          return jsonResponse(sessionUser)
        }

        if (url.includes('/analytics/overview')) {
          return overviewOk()
        }

        if (url.includes('/analytics/')) {
          return jsonResponse({ data: [], pagination: { page: 1, limit: 10, total: 0, totalPages: 1 } })
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )

    renderWithApp('/compras/16?customerName=Ana')
    expect(await screen.findByRole('heading', { name: 'Entrar' })).toBeInTheDocument()
    expect(screen.queryByText('Detalhe da compra')).not.toBeInTheDocument()

    await user.type(screen.getByLabelText('E-mail'), 'ana.souza@example.test')
    await user.type(screen.getByLabelText('Senha'), 'a-valid-passphrase')
    await user.click(screen.getByRole('button', { name: 'Entrar' }))

    expect(await screen.findByText('Detalhe da compra')).toBeInTheDocument()
  })

  it('keeps invalid credentials on the login form', async () => {
    const user = userEvent.setup()
    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL) => {
        const url = String(input)
        if (url === '/api/v1/auth/me') {
          return jsonResponse({ message: 'Não autorizado.' }, 401)
        }

        if (url === '/api/v1/auth/csrf') {
          return jsonResponse(csrfTokens)
        }

        if (url === '/api/v1/auth/login') {
          return jsonResponse({ message: 'Credenciais inválidas.' }, 401)
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )

    renderWithApp('/login')
    await user.type(await screen.findByLabelText('E-mail'), 'ana.souza@example.test')
    await user.type(screen.getByLabelText('Senha'), 'wrong-passphrase')
    await user.click(screen.getByRole('button', { name: 'Entrar' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('Credenciais inválidas.')
    expect(screen.getByRole('heading', { name: 'Entrar' })).toBeInTheDocument()
  })

  it('surfaces CSRF and rate-limit failures without retrying login', async () => {
    const user = userEvent.setup()
    const fetchMock = vi.fn(async (input: RequestInfo | URL) => {
      const url = String(input)
      if (url === '/api/v1/auth/me') {
        return jsonResponse({ message: 'Não autorizado.' }, 401)
      }

      if (url === '/api/v1/auth/csrf') {
        return jsonResponse(csrfTokens)
      }

      if (url === '/api/v1/auth/login') {
        return jsonResponse({ message: 'Token CSRF inválido.' }, 403)
      }

      return jsonResponse({ message: 'not found' }, 404)
    })
    vi.stubGlobal('fetch', fetchMock)

    renderWithApp('/login')
    await user.type(await screen.findByLabelText('E-mail'), 'ana.souza@example.test')
    await user.type(screen.getByLabelText('Senha'), 'a-valid-passphrase')
    await user.click(screen.getByRole('button', { name: 'Entrar' }))
    expect(await screen.findByRole('alert')).toHaveTextContent('Token CSRF inválido.')

    fetchMock.mockImplementation(async (input: RequestInfo | URL) => {
      const url = String(input)
      if (url === '/api/v1/auth/me') {
        return jsonResponse({ message: 'Não autorizado.' }, 401)
      }

      if (url === '/api/v1/auth/csrf') {
        return jsonResponse(csrfTokens)
      }

      if (url === '/api/v1/auth/login') {
        return jsonResponse({ message: 'Muitas tentativas. Tente novamente mais tarde.' }, 429)
      }

      return jsonResponse({ message: 'not found' }, 404)
    })

    await user.click(screen.getByRole('button', { name: 'Entrar' }))
    expect(await screen.findByRole('alert')).toHaveTextContent('Muitas tentativas. Tente novamente mais tarde.')

    const loginCalls = fetchMock.mock.calls.filter(([request]) => String(request) === '/api/v1/auth/login')
    expect(loginCalls).toHaveLength(2)
  })

  it('maps network failures on login', async () => {
    const user = userEvent.setup()
    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL) => {
        const url = String(input)
        if (url === '/api/v1/auth/me') {
          return jsonResponse({ message: 'Não autorizado.' }, 401)
        }

        throw new TypeError('Failed to fetch')
      }),
    )

    renderWithApp('/login')
    await user.type(await screen.findByLabelText('E-mail'), 'ana.souza@example.test')
    await user.type(screen.getByLabelText('Senha'), 'a-valid-passphrase')
    await user.click(screen.getByRole('button', { name: 'Entrar' }))
    expect(await screen.findByRole('alert')).toHaveTextContent('Falha de comunicação com o backend.')
  })

  it('ignores an external redirect target', async () => {
    const user = userEvent.setup()
    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL) => {
        const url = String(input)
        if (url === '/api/v1/auth/me') {
          return jsonResponse({ message: 'Não autorizado.' }, 401)
        }

        if (url === '/api/v1/auth/csrf') {
          return jsonResponse(csrfTokens)
        }

        if (url === '/api/v1/auth/login') {
          return jsonResponse(sessionUser)
        }

        if (url.includes('/analytics/overview')) {
          return overviewOk()
        }

        if (url.includes('/analytics/')) {
          return jsonResponse({ data: [], pagination: { page: 1, limit: 10, total: 0, totalPages: 1 } })
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )

    renderWithApp('/login?from=https://evil.example/phishing')
    await user.type(await screen.findByLabelText('E-mail'), 'ana.souza@example.test')
    await user.type(screen.getByLabelText('Senha'), 'a-valid-passphrase')
    await user.click(screen.getByRole('button', { name: 'Entrar' }))

    expect(await screen.findByText('Clientes únicos')).toBeInTheDocument()
    expect(screen.queryByRole('heading', { name: 'Entrar' })).not.toBeInTheDocument()
  })

  it('does not keep an authenticated user on login', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL) => {
        const url = String(input)
        if (url === '/api/v1/auth/me') {
          return jsonResponse(sessionUser)
        }

        if (url.includes('/analytics/overview')) {
          return overviewOk()
        }

        if (url.includes('/analytics/')) {
          return jsonResponse({ data: [], pagination: { page: 1, limit: 10, total: 0, totalPages: 1 } })
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )

    renderWithApp('/login')
    expect(await screen.findByText('Clientes únicos')).toBeInTheDocument()
    await waitFor(() => {
      expect(screen.queryByRole('heading', { name: 'Entrar' })).not.toBeInTheDocument()
    })
  })
})
