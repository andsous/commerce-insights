import { createContext } from 'react'
import type { AuthUser } from '../api/types'

export type AuthStatus = 'verifying' | 'authenticated' | 'unauthenticated' | 'expired' | 'error'

export type AuthContextValue = {
  status: AuthStatus
  user: AuthUser | null
  login: (email: string, password: string) => Promise<AuthUser>
  logout: () => Promise<void>
  retrySession: () => Promise<unknown>
  sessionError: unknown
  loginPending: boolean
  logoutPending: boolean
  logoutError: string | null
}

export const AuthContext = createContext<AuthContextValue | null>(null)
