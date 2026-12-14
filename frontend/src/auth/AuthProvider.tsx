import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useCallback, useLayoutEffect, useMemo, useState, type ReactNode } from 'react'
import {
  ApiError,
  fetchCsrfTokens,
  fetchCurrentUser,
  loginWithPassword,
  logoutCurrentUser,
  registerSessionExpiredHandler,
} from '../api/client'
import { queryErrorMessage } from '../api/queryError'
import type { AuthUser } from '../api/types'
import { AuthContext, type AuthStatus } from './AuthContext'

function isUnauthorized(error: unknown): boolean {
  return error instanceof ApiError && error.status === 401
}

function clearPrivateCache(queryClient: ReturnType<typeof useQueryClient>): void {
  void queryClient.cancelQueries({
    predicate: (query) => query.queryKey[0] !== 'auth',
  })
  queryClient.removeQueries({
    predicate: (query) => query.queryKey[0] !== 'auth',
  })
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient()
  const [expired, setExpired] = useState(false)

  const meQuery = useQuery({
    queryKey: ['auth', 'me'],
    queryFn: ({ signal }) => fetchCurrentUser(signal),
    enabled: !expired,
    retry: false,
    refetchOnWindowFocus: false,
    staleTime: 0,
  })

  const markExpired = useCallback(() => {
    setExpired(true)
    clearPrivateCache(queryClient)
    queryClient.removeQueries({ queryKey: ['auth', 'me'] })
  }, [queryClient])

  useLayoutEffect(() => registerSessionExpiredHandler(markExpired), [markExpired])

  const loginMutation = useMutation({
    retry: false,
    mutationFn: async ({ email, password }: { email: string; password: string }) => {
      const tokens = await fetchCsrfTokens()
      return loginWithPassword(email, password, tokens.login)
    },
    onSuccess: (user) => {
      setExpired(false)
      clearPrivateCache(queryClient)
      queryClient.setQueryData(['auth', 'me'], user)
    },
  })

  const logoutMutation = useMutation({
    retry: false,
    mutationFn: async () => {
      const tokens = await fetchCsrfTokens()
      try {
        await logoutCurrentUser(tokens.logout)
      } catch (error) {
        if (isUnauthorized(error)) {
          return
        }

        throw error
      }
    },
    onSuccess: () => {
      setExpired(false)
      void queryClient.cancelQueries()
      queryClient.clear()
    },
  })

  const login = useCallback(
    async (email: string, password: string): Promise<AuthUser> => {
      loginMutation.reset()
      return loginMutation.mutateAsync({ email, password })
    },
    [loginMutation],
  )

  const logout = useCallback(async () => {
    logoutMutation.reset()
    await logoutMutation.mutateAsync()
  }, [logoutMutation])

  const status: AuthStatus = useMemo(() => {
    if (expired) {
      return 'expired'
    }

    if (meQuery.data) {
      return 'authenticated'
    }

    if (meQuery.isPending) {
      return 'verifying'
    }

    if (meQuery.isError) {
      if (isUnauthorized(meQuery.error)) {
        return 'unauthenticated'
      }

      return 'error'
    }

    return 'unauthenticated'
  }, [expired, meQuery.data, meQuery.error, meQuery.isError, meQuery.isPending])

  const value = useMemo(
    () => ({
      status,
      user: meQuery.data ?? null,
      login,
      logout,
      retrySession: () => meQuery.refetch(),
      sessionError: meQuery.error,
      loginPending: loginMutation.isPending,
      logoutPending: logoutMutation.isPending,
      logoutError: logoutMutation.isError ? queryErrorMessage(logoutMutation.error) : null,
    }),
    [
      login,
      loginMutation.isPending,
      logout,
      logoutMutation.error,
      logoutMutation.isError,
      logoutMutation.isPending,
      meQuery,
      status,
    ],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
