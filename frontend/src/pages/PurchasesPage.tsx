import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { fetchPurchases } from '../api/client'
import { queryErrorMessage } from '../api/queryError'
import { EmptyState } from '../components/EmptyState'
import { ErrorState } from '../components/ErrorState'
import { LoadingState } from '../components/LoadingState'
import { formatMoney } from '../lib/format'

export function PurchasesPage() {
  const purchasesQuery = useQuery({
    queryKey: ['purchases', 'list'],
    queryFn: ({ signal }) => fetchPurchases(signal),
  })

  return (
    <main className="w-full px-6 py-6 md:px-8 md:py-8">
      {purchasesQuery.isPending ? <LoadingState /> : null}
      {purchasesQuery.isError ? (
        <ErrorState message={queryErrorMessage(purchasesQuery.error)} onRetry={() => void purchasesQuery.refetch()} />
      ) : null}
      {purchasesQuery.data && purchasesQuery.data.data.length === 0 ? (
        <EmptyState title="Nenhuma compra encontrada." />
      ) : null}
      {purchasesQuery.data && purchasesQuery.data.data.length > 0 ? (
        <ul className="divide-y divide-app-border border border-app-border bg-app-surface">
          {purchasesQuery.data.data.map((purchase) => (
            <li key={purchase.id}>
              <Link
                to={`/compras/${purchase.id}`}
                className="flex items-center justify-between gap-4 px-4 py-3 text-sm hover:bg-app-bg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-accent"
              >
                <span className="font-medium text-app-text">{purchase.referenceCode}</span>
                <span className="tabular text-app-muted">{formatMoney(purchase.amount)}</span>
              </Link>
            </li>
          ))}
        </ul>
      ) : null}
    </main>
  )
}
