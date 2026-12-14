import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { csrfTokens, jsonResponse, overviewFixture, purchaseRow, sessionUser } from '../test/fixtures'
import { withAuthenticatedSession } from '../test/authFetch'
import { renderWithApp } from '../test/render'

describe('session lifecycle', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('does not render private content while the session is unknown', async () => {
    let release: ((response: Response) => void) | undefined
    const pending = new Promise<Response>((resolve) => {
      release = resolve
    })

    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL) => {
        if (String(input) === '/api/v1/auth/me') {
          return pending
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )

    renderWithApp('/')
    expect(await screen.findByText('Verificando sessão.')).toBeInTheDocument()
    expect(screen.queryByText('Clientes únicos')).not.toBeInTheDocument()
    release?.(jsonResponse({ message: 'Não autorizado.' }, 401))
    expect(await screen.findByRole('heading', { name: 'Entrar' })).toBeInTheDocument()
  })

  it('treats commercial HTTP 401 as an expired session and keeps filters', async () => {
    const fetchMock = vi.fn(
      withAuthenticatedSession(async (input) => {
        const url = String(input)
        if (url.startsWith('/api/v1/purchases')) {
          return jsonResponse({ message: 'Não autorizado.' }, 401)
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )
    vi.stubGlobal('fetch', fetchMock)

    renderWithApp('/compras?customerName=Ana&page=2')
    expect(await screen.findByText('Sua sessão expirou. Entre novamente para continuar.')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'Entrar' })).toBeInTheDocument()
  })

  it('logs out, clears private cache and isolates the next session', async () => {
    const user = userEvent.setup()
    let session: typeof sessionUser | null = sessionUser
    const bruno = { ...sessionUser, id: '2', name: 'Bruno Costa', email: 'bruno.costa@example.test' }
    let purchasesReleased: ((response: Response) => void) | undefined
    const firstPurchases = new Promise<Response>((resolve) => {
      purchasesReleased = resolve
    })
    let purchasesCalls = 0

    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
        const url = String(input)
        if (url === '/api/v1/auth/me') {
          return session ? jsonResponse(session) : jsonResponse({ message: 'Não autorizado.' }, 401)
        }

        if (url === '/api/v1/auth/csrf') {
          return jsonResponse(csrfTokens)
        }

        if (url === '/api/v1/auth/logout') {
          const body = JSON.parse(String(init?.body ?? '{}')) as { _csrf_token?: string }
          expect(body._csrf_token).toBe(csrfTokens.logout)
          session = null
          return new Response(null, { status: 204 })
        }

        if (url === '/api/v1/auth/login') {
          session = bruno
          return jsonResponse(bruno)
        }

        if (url.startsWith('/api/v1/purchases')) {
          purchasesCalls += 1
          if (purchasesCalls === 1) {
            return firstPurchases
          }

          return jsonResponse({
            data: [{ ...purchaseRow, referenceCode: 'USER-B' }],
            pagination: { page: 1, limit: 20, total: 1, totalPages: 1 },
          })
        }

        if (url.includes('/analytics/overview')) {
          return jsonResponse(overviewFixture)
        }

        if (url.includes('/analytics/')) {
          return jsonResponse({ data: [], pagination: { page: 1, limit: 10, total: 0, totalPages: 1 } })
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )

    const view = renderWithApp('/compras')
    await screen.findByText('Ana Souza')

    await user.click(screen.getByRole('button', { name: 'Sair' }))
    purchasesReleased?.(
      jsonResponse({
        data: [{ ...purchaseRow, referenceCode: 'USER-A' }],
        pagination: { page: 1, limit: 20, total: 1, totalPages: 1 },
      }),
    )
    expect(await screen.findByRole('heading', { name: 'Entrar' })).toBeInTheDocument()
    expect(screen.queryByText('USER-A')).not.toBeInTheDocument()
    expect(view.client.getQueryCache().findAll({ predicate: (query) => query.queryKey[0] === 'session' })).toHaveLength(0)

    await user.type(screen.getByLabelText('E-mail'), 'bruno.costa@example.test')
    await user.type(screen.getByLabelText('Senha'), 'a-valid-passphrase')
    await user.click(screen.getByRole('button', { name: 'Entrar' }))

    expect(await screen.findByText('Bruno Costa')).toBeInTheDocument()
    await user.click(screen.getByRole('link', { name: 'Compras' }))
    expect(await screen.findByText('USER-B')).toBeInTheDocument()
    expect(screen.queryByText('USER-A')).not.toBeInTheDocument()
  })

  it('does not treat a failed logout as a completed session end', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL) => {
        const url = String(input)
        if (url === '/api/v1/auth/me') {
          return jsonResponse(sessionUser)
        }

        if (url === '/api/v1/auth/csrf') {
          return jsonResponse(csrfTokens)
        }

        if (url === '/api/v1/auth/logout') {
          return jsonResponse({ message: 'Falha ao consultar o backend.' }, 500)
        }

        if (url.includes('/analytics/overview')) {
          return jsonResponse(overviewFixture)
        }

        if (url.includes('/analytics/')) {
          return jsonResponse({ data: [], pagination: { page: 1, limit: 10, total: 0, totalPages: 1 } })
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )

    const user = userEvent.setup()
    renderWithApp('/')
    expect(await screen.findByText('Clientes únicos')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Sair' }))
    expect(await screen.findByRole('alert')).toHaveTextContent('Não foi possível encerrar a sessão.')
    expect(screen.getByText('Clientes únicos')).toBeInTheDocument()
  })

  it('distinguishes a session probe failure from anonymous access', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async (input: RequestInfo | URL) => {
        if (String(input) === '/api/v1/auth/me') {
          return jsonResponse({ message: 'Falha ao consultar o backend.' }, 500)
        }

        return jsonResponse({ message: 'not found' }, 404)
      }),
    )

    renderWithApp('/')
    expect(await screen.findByRole('alert')).toHaveTextContent('Falha ao consultar o backend.')
    expect(screen.queryByRole('heading', { name: 'Entrar' })).not.toBeInTheDocument()
    expect(screen.queryByText('Clientes únicos')).not.toBeInTheDocument()
  })
})
