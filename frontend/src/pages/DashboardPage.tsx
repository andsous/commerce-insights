import { useQuery } from '@tanstack/react-query'
import { fetchHealth, fetchPurchases } from '../api/client'
import { queryErrorMessage } from '../api/queryError'
import { EmptyState } from '../components/EmptyState'
import { ErrorState } from '../components/ErrorState'
import { LoadingState } from '../components/LoadingState'
import { PageHeader } from '../components/PageHeader'

export function DashboardPage() {
  const healthQuery = useQuery({
    queryKey: ['health'],
    queryFn: ({ signal }) => fetchHealth(signal),
  })
  const purchasesQuery = useQuery({
    queryKey: ['purchases', 'list'],
    queryFn: ({ signal }) => fetchPurchases(signal),
  })

  const isLoading = healthQuery.isPending || purchasesQuery.isPending
  const errorMessage = healthQuery.error
    ? queryErrorMessage(healthQuery.error)
    : purchasesQuery.error
      ? queryErrorMessage(purchasesQuery.error)
      : null

  return (
    <>
      <PageHeader title="Visão geral" />
      <main className="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6">
        {isLoading ? <LoadingState label="Consultando a API." /> : null}
        {errorMessage ? <ErrorState message={errorMessage} /> : null}
        {!isLoading && !errorMessage && healthQuery.data?.status === 'ok' ? (
          purchasesQuery.data?.pagination.total === 0 ? (
            <EmptyState title="Nenhuma compra registrada." />
          ) : (
            <p className="text-sm text-app-muted">A API respondeu com sucesso.</p>
          )
        ) : null}
      </main>
    </>
  )
}
