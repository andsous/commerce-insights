import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { queryErrorMessage } from '../api/queryError'
import { ErrorState } from '../components/ErrorState'
import { LoadingState } from '../components/LoadingState'
import { loginRedirect } from './safeRedirect'
import { useAuth } from './useAuth'

export function ProtectedRoute() {
  const { status, retrySession, sessionError } = useAuth()
  const location = useLocation()

  if (status === 'verifying') {
    return (
      <div className="flex h-full items-center justify-center bg-app-bg">
        <LoadingState label="Verificando sessão." />
      </div>
    )
  }

  if (status === 'error') {
    return (
      <div className="flex h-full items-center justify-center bg-app-bg p-6">
        <ErrorState message={queryErrorMessage(sessionError)} onRetry={() => void retrySession()} />
      </div>
    )
  }

  if (status === 'unauthenticated' || status === 'expired') {
    return (
      <Navigate
        to={loginRedirect(location.pathname, location.search)}
        replace
        state={{ expired: status === 'expired', from: `${location.pathname}${location.search}` }}
      />
    )
  }

  return <Outlet />
}
