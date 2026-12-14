import { useQuery } from '@tanstack/react-query'
import { Link, useLocation, useParams } from 'react-router-dom'
import { fetchPurchase } from '../api/client'
import { useAuth } from '../auth/useAuth'
import { queryErrorMessage } from '../api/queryError'
import { ErrorState } from '../components/ErrorState'
import { Skeleton } from '../components/Skeleton'
import { formatDateTime, formatInteger, formatLineSubtotal, formatMoney, sourceLabel } from '../lib/format'

export function PurchaseDetailPage() {
  const { user } = useAuth()
  const sessionKey = user?.id ?? 'anonymous'
  const { id } = useParams()
  const location = useLocation()
  const purchaseId = id ?? ''
  const listHref = `/compras${location.search}`
  const purchaseQuery = useQuery({
    queryKey: ['session', sessionKey, 'purchases', purchaseId],
    queryFn: ({ signal }) => fetchPurchase(purchaseId, signal),
    enabled: Boolean(user) && /^\d+$/.test(purchaseId),
  })

  return (
    <main className="w-full px-6 py-6 md:px-8 md:py-8">
      <p className="mb-4 text-sm">
        <Link
          to={listHref}
          className="font-medium text-app-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary"
        >
          Voltar para compras
        </Link>
      </p>
      {!/^\d+$/.test(purchaseId) ? <ErrorState message="Compra não encontrada." /> : null}
      {/^\d+$/.test(purchaseId) && purchaseQuery.isPending ? (
        <div className="space-y-3">
          <Skeleton className="h-28 rounded-lg" />
          <Skeleton className="h-40 rounded-lg" />
        </div>
      ) : null}
      {purchaseQuery.isError ? (
        <ErrorState message={queryErrorMessage(purchaseQuery.error)} onRetry={() => void purchaseQuery.refetch()} />
      ) : null}
      {purchaseQuery.data ? (
        <div className="space-y-6">
          <div className="grid gap-4 lg:grid-cols-3">
            <dl className="grid gap-4 rounded-app-card border border-app-border bg-app-surface p-5 text-sm sm:grid-cols-2 lg:col-span-2">
              <Info label="Referência" value={purchaseQuery.data.referenceCode} />
              <Info label="Data" value={formatDateTime(purchaseQuery.data.purchasedAt)} />
              <Info label="Origem" value={sourceLabel(purchaseQuery.data.source)} />
              <Info label="Cliente" value={purchaseQuery.data.customer.name} />
              <Info label="E-mail" value={purchaseQuery.data.customer.email} />
              <Info label="CPF" value={purchaseQuery.data.customer.cpf} />
            </dl>
            <dl className="grid gap-4 rounded-app-card border border-app-border bg-white p-5 text-sm">
              <Info label="Valor líquido" value={formatMoney(purchaseQuery.data.amount)} tabular />
              <Info label="Desconto total" value={formatMoney(purchaseQuery.data.discount)} tabular />
            </dl>
          </div>
          <section className="overflow-x-auto rounded-app-card border border-app-border bg-app-surface">
            <h2 className="border-b border-app-border px-4 py-3 text-sm font-semibold tracking-tight text-app-text">
              Produtos
            </h2>
            <table className="w-full min-w-[40rem] border-collapse text-sm">
              <thead>
                <tr className="border-b border-app-border bg-app-bg text-[11px] tracking-[0.06em] text-app-muted uppercase">
                  <th className="px-4 py-3 text-left font-medium">Produto</th>
                  <th className="px-4 py-3 text-right font-medium">Quantidade</th>
                  <th className="px-4 py-3 text-right font-medium">Preço unitário</th>
                  <th className="px-4 py-3 text-right font-medium">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                {purchaseQuery.data.items.map((item) => (
                  <tr key={`${item.productName}-${item.unitPrice}`} className="border-b border-app-border last:border-b-0 transition-colors duration-150 hover:bg-app-bg">
                    <td className="px-4 py-3 text-app-text">{item.productName}</td>
                    <td className="px-4 py-3 text-right tabular text-app-text">{formatInteger(item.quantity)}</td>
                    <td className="px-4 py-3 text-right tabular text-app-text">{formatMoney(item.unitPrice)}</td>
                    <td className="px-4 py-3 text-right tabular font-medium text-app-primary">
                      {formatLineSubtotal(item.quantity, item.unitPrice)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </section>
          <section className="rounded-app-card border border-app-border bg-app-surface p-5 text-sm">
            <h2 className="text-sm font-semibold tracking-tight text-app-text">Observações</h2>
            <p className="mt-2 text-app-muted">
              {purchaseQuery.data.notes && purchaseQuery.data.notes !== ''
                ? purchaseQuery.data.notes
                : 'Nenhuma observação registrada.'}
            </p>
            <p className="mt-4 text-xs text-app-muted">
              O valor líquido é o informado pela API. O subtotal dos itens é apenas uma visualização do preço unitário
              bruto vezes a quantidade e pode não coincidir com o líquido após desconto.
            </p>
          </section>
        </div>
      ) : null}
    </main>
  )
}

function Info({ label, value, tabular = false }: { label: string; value: string; tabular?: boolean }) {
  return (
    <div>
      <dt className="text-[11px] font-medium tracking-[0.08em] text-app-muted uppercase">{label}</dt>
      <dd className={`mt-1.5 font-medium ${tabular ? 'tabular text-[22px] tracking-tight text-app-primary' : 'text-app-text'}`}>{value}</dd>
    </div>
  )
}
