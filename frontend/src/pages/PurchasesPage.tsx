import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { fetchPurchases } from '../api/client'
import { queryErrorMessage } from '../api/queryError'
import { EmptyState } from '../components/EmptyState'
import { ErrorState } from '../components/ErrorState'
import { LoadingState } from '../components/LoadingState'
import { PageHeader } from '../components/PageHeader'

export function PurchasesPage() {
  const purchasesQuery = useQuery({
    queryKey: ['purchases', 'list'],
    queryFn: ({ signal }) => fetchPurchases(signal),
  })

  return (
    <>
      <PageHeader title="Compras" />
      <main className="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6">
        {purchasesQuery.isPending ? <LoadingState /> : null}
        {purchasesQuery.isError ? <ErrorState message={queryErrorMessage(purchasesQuery.error)} /> : null}
        {purchasesQuery.data && purchasesQuery.data.data.length === 0 ? (
          <EmptyState title="Nenhuma compra encontrada." />
        ) : null}
        {purchasesQuery.data && purchasesQuery.data.data.length > 0 ? (
          <ul className="divide-y divide-app-border rounded-md border border-app-border bg-app-surface">
            {purchasesQuery.data.data.map((purchase) => (
              <li key={purchase.id}>
                <Link
                  to={`/compras/${purchase.id}`}
                  className="flex items-center justify-between gap-4 px-4 py-3 text-sm hover:bg-app-bg"
                >
                  <span className="font-medium text-app-text">{purchase.referenceCode}</span>
                  <span className="text-app-muted">{purchase.amount}</span>
                </Link>
              </li>
            ))}
          </ul>
        ) : null}
      </main>
    </>
  )
}
