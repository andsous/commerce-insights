import { useQuery } from '@tanstack/react-query'
import { useMemo, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { fetchPurchases } from '../api/client'
import { useAuth } from '../auth/useAuth'
import { queryErrorMessage } from '../api/queryError'
import { Button } from '../components/Button'
import { EmptyState } from '../components/EmptyState'
import { ErrorState } from '../components/ErrorState'
import { Select } from '../components/Select'
import { Skeleton } from '../components/Skeleton'
import { formatDateTime, formatInteger, formatMoney, sourceLabel } from '../lib/format'
import { PurchaseFilters } from '../purchases/PurchaseFilters'
import {
  emptyPurchaseQuery,
  parsePurchaseQuery,
  purchaseSearchString,
  serializePurchaseQuery,
  type PurchaseQuery,
  type SortField,
} from '../purchases/query'

export function PurchasesPage() {
  const { user } = useAuth()
  const sessionKey = user?.id ?? 'anonymous'
  const [searchParams, setSearchParams] = useSearchParams()
  const applied = useMemo(() => parsePurchaseQuery(searchParams), [searchParams])
  const [draft, setDraft] = useState<PurchaseQuery>(applied)
  const search = purchaseSearchString(applied)
  const listPath = search === '' ? '' : `?${search}`

  const purchasesQuery = useQuery({
    queryKey: ['session', sessionKey, 'purchases', 'list', search],
    queryFn: ({ signal }) => fetchPurchases(signal, search),
    enabled: Boolean(user),
  })

  const pagination = purchasesQuery.data?.pagination
  const from = pagination ? (pagination.total === 0 ? 0 : (pagination.page - 1) * pagination.limit + 1) : 0
  const to = pagination ? Math.min(pagination.page * pagination.limit, pagination.total) : 0

  function patchDraft(patch: Partial<PurchaseQuery>) {
    setDraft((current) => ({ ...current, ...patch }))
  }

  function applyFilters() {
    setSearchParams(
      serializePurchaseQuery({
        ...draft,
        page: 1,
        limit: applied.limit,
        sortField: applied.sortField,
        sortDirection: applied.sortDirection,
      }),
    )
  }

  function clearFilters() {
    const next = {
      ...emptyPurchaseQuery(),
      limit: applied.limit,
      sortField: applied.sortField,
      sortDirection: applied.sortDirection,
    }
    setDraft(next)
    setSearchParams(serializePurchaseQuery(next))
  }

  function updateList(patch: Partial<PurchaseQuery>) {
    setSearchParams(serializePurchaseQuery({ ...applied, ...patch }))
  }

  function toggleSort(field: SortField) {
    const direction = applied.sortField === field && applied.sortDirection === 'DESC' ? 'ASC' : 'DESC'
    updateList({ sortField: field, sortDirection: direction, page: 1 })
  }

  function changeLimit(value: string) {
    if (value === '20') {
      updateList({ limit: 20, page: 1 })
    }
    if (value === '50') {
      updateList({ limit: 50, page: 1 })
    }
    if (value === '100') {
      updateList({ limit: 100, page: 1 })
    }
  }

  return (
    <main className="w-full px-6 py-6 md:px-8 md:py-8">
      <PurchaseFilters
        draft={draft}
        applied={applied}
        onChange={patchDraft}
        onApply={applyFilters}
        onClear={clearFilters}
      />

      <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p className="text-sm text-app-muted">
          {pagination
            ? `${formatInteger(pagination.total)} ${pagination.total === 1 ? 'resultado' : 'resultados'}`
            : 'Consultando compras.'}
        </p>
        <label className="flex items-center gap-2 text-sm text-app-muted">
          Por página
          <Select className="w-24" value={String(applied.limit)} onChange={(event) => changeLimit(event.target.value)}>
            <option value="20">20</option>
            <option value="50">50</option>
            <option value="100">100</option>
          </Select>
        </label>
      </div>

      <div className="mt-4 overflow-x-auto rounded-app-card border border-app-border bg-app-surface">
        {purchasesQuery.isPending ? (
          <div className="space-y-2 p-4">
            <Skeleton className="h-8" />
            <Skeleton className="h-8" />
            <Skeleton className="h-8" />
          </div>
        ) : null}
        {purchasesQuery.isError ? (
          <div className="p-4">
            <ErrorState message={queryErrorMessage(purchasesQuery.error)} onRetry={() => void purchasesQuery.refetch()} />
          </div>
        ) : null}
        {purchasesQuery.data && purchasesQuery.data.data.length === 0 ? (
          <div className="p-4">
            <EmptyState title="Nenhuma compra encontrada." description="Ajuste os filtros e aplique novamente." />
          </div>
        ) : null}
        {purchasesQuery.data && purchasesQuery.data.data.length > 0 ? (
          <table className="w-full min-w-[64rem] border-collapse text-sm">
            <thead>
              <tr className="border-b border-app-border bg-app-bg text-[11px] tracking-[0.06em] text-app-muted uppercase">
                <SortHeader label="Referência" field="referenceCode" current={applied} onSort={toggleSort} />
                <th className="px-4 py-3 text-left font-medium">Cliente</th>
                <SortHeader label="Data da compra" field="purchasedAt" current={applied} onSort={toggleSort} />
                <th className="px-4 py-3 text-right font-medium">Quantidade</th>
                <th className="px-4 py-3 text-right font-medium">Desconto</th>
                <SortHeader label="Valor total" field="amount" current={applied} onSort={toggleSort} align="right" />
                <th className="px-4 py-3 text-left font-medium">Origem</th>
                <th className="px-4 py-3 text-left font-medium">Ação</th>
              </tr>
            </thead>
            <tbody>
              {purchasesQuery.data.data.map((purchase) => (
                <tr key={purchase.id} className="border-b border-app-border last:border-b-0 transition-colors duration-150 hover:bg-app-bg">
                  <td className="px-4 py-3 font-medium text-app-text">{purchase.referenceCode}</td>
                  <td className="px-4 py-3 text-app-text">
                    <span className="block">{purchase.customer.name}</span>
                    <span className="text-xs text-app-muted">{purchase.customer.cpf}</span>
                  </td>
                  <td className="px-4 py-3 text-app-text">{formatDateTime(purchase.purchasedAt)}</td>
                  <td className="px-4 py-3 text-right tabular text-app-text">{formatInteger(purchase.totalQuantity)}</td>
                  <td className="px-4 py-3 text-right tabular text-app-text">{formatMoney(purchase.discount)}</td>
                  <td className="px-4 py-3 text-right tabular font-medium text-app-primary">{formatMoney(purchase.amount)}</td>
                  <td className="px-4 py-3 text-app-text">{sourceLabel(purchase.source)}</td>
                  <td className="px-4 py-3">
                    <Link
                      to={`/compras/${purchase.id}${listPath}`}
                      className="text-sm font-medium text-app-primary hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary"
                    >
                      Visualizar
                    </Link>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : null}
      </div>

      {pagination && pagination.total > 0 ? (
        <div className="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-app-muted">
          <p>
            Exibindo {formatInteger(from)}–{formatInteger(to)} de {formatInteger(pagination.total)}
          </p>
          {pagination.totalPages > 1 ? (
            <div className="flex items-center gap-2">
              <span>
                Página {formatInteger(pagination.page)} de {formatInteger(pagination.totalPages)}
              </span>
              <Button disabled={pagination.page <= 1} onClick={() => updateList({ page: applied.page - 1 })}>
                Anterior
              </Button>
              <Button
                disabled={pagination.page >= pagination.totalPages}
                onClick={() => updateList({ page: applied.page + 1 })}
              >
                Próxima
              </Button>
            </div>
          ) : null}
        </div>
      ) : null}
    </main>
  )
}

function SortHeader({
  label,
  field,
  current,
  onSort,
  align = 'left',
}: {
  label: string
  field: SortField
  current: PurchaseQuery
  onSort: (field: SortField) => void
  align?: 'left' | 'right'
}) {
  const active = current.sortField === field

  return (
    <th className={`px-4 py-3 font-medium ${align === 'right' ? 'text-right' : 'text-left'}`}>
      <button
        type="button"
        className={`inline-flex items-center gap-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary ${
          align === 'right' ? 'flex-row-reverse' : ''
        }`}
        onClick={() => onSort(field)}
      >
        {label}
        {active ? <span aria-hidden="true">{current.sortDirection === 'ASC' ? '↑' : '↓'}</span> : null}
      </button>
    </th>
  )
}
