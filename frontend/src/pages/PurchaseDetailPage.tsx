import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { fetchPurchase } from '../api/client'
import { queryErrorMessage } from '../api/queryError'
import { ErrorState } from '../components/ErrorState'
import { LoadingState } from '../components/LoadingState'
import { PageHeader } from '../components/PageHeader'

export function PurchaseDetailPage() {
  const { id } = useParams()
  const purchaseId = id ?? ''
  const purchaseQuery = useQuery({
    queryKey: ['purchases', purchaseId],
    queryFn: ({ signal }) => fetchPurchase(purchaseId, signal),
    enabled: /^\d+$/.test(purchaseId),
  })

  return (
    <>
      <PageHeader title="Detalhe da compra" />
      <main className="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6">
        <p className="mb-4 text-sm">
          <Link to="/compras" className="text-app-accent hover:underline">
            Voltar para compras
          </Link>
        </p>
        {!/^\d+$/.test(purchaseId) ? <ErrorState message="Compra não encontrada." /> : null}
        {/^\d+$/.test(purchaseId) && purchaseQuery.isPending ? <LoadingState /> : null}
        {purchaseQuery.isError ? <ErrorState message={queryErrorMessage(purchaseQuery.error)} /> : null}
        {purchaseQuery.data ? (
          <dl className="grid gap-3 rounded-md border border-app-border bg-app-surface p-4 text-sm sm:grid-cols-2">
            <div>
              <dt className="text-app-muted">Referência</dt>
              <dd className="mt-1 text-app-text">{purchaseQuery.data.referenceCode}</dd>
            </div>
            <div>
              <dt className="text-app-muted">Valor</dt>
              <dd className="mt-1 text-app-text">{purchaseQuery.data.amount}</dd>
            </div>
            <div>
              <dt className="text-app-muted">Cliente</dt>
              <dd className="mt-1 text-app-text">{purchaseQuery.data.customer.name}</dd>
            </div>
            <div>
              <dt className="text-app-muted">Origem</dt>
              <dd className="mt-1 text-app-text">{purchaseQuery.data.source}</dd>
            </div>
          </dl>
        ) : null}
      </main>
    </>
  )
}
