import { csrfTokens, isAuthMeUrl, jsonResponse, sessionUser } from './fixtures'
import type { AuthUser } from '../api/types'

type FetchImpl = (input: RequestInfo | URL, init?: RequestInit) => Promise<Response>

export function withAuthenticatedSession(handler: FetchImpl, user: AuthUser = sessionUser): FetchImpl {
  return async (input, init) => {
    const url = String(input)
    if (isAuthMeUrl(url)) {
      return jsonResponse(user)
    }

    if (url === '/api/v1/auth/csrf') {
      return jsonResponse(csrfTokens)
    }

    if (url === '/api/v1/auth/logout') {
      return new Response(null, { status: 204 })
    }

    return handler(input, init)
  }
}
