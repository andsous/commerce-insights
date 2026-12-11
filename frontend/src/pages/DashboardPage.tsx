import { useQuery } from '@tanstack/react-query'
import { useMemo, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import {
  fetchAnalyticsCustomers,
  fetchAnalyticsOverview,
  fetchAnalyticsProducts,
  fetchAnalyticsTimeline,
} from '../api/client'
import { queryErrorMessage } from '../api/queryError'
import { ErrorState } from '../components/ErrorState'
import { OverviewMetrics } from '../dashboard/OverviewMetrics'
import { PeriodFilter } from '../dashboard/PeriodFilter'
import { RankTable } from '../dashboard/RankTable'
import { SalesChart } from '../dashboard/SalesChart'
import { formatInteger, formatMoney } from '../lib/format'
import {
  compareYmd,
  isValidYmd,
  parsePeriodSearch,
  periodSearch,
  rangeFromPreset,
  type PeriodPreset,
} from '../lib/period'
import { useAuth } from '../auth/useAuth'

const PAGE_SIZE = 10

export function DashboardPage() {
  const { user } = useAuth()
  const sessionKey = user?.id ?? 'anonymous'
  const [searchParams, setSearchParams] = useSearchParams()
  const range = useMemo(() => parsePeriodSearch(searchParams), [searchParams])
  const [draftFrom, setDraftFrom] = useState<string | null>(null)
  const [draftTo, setDraftTo] = useState<string | null>(null)
  const [customerPage, setCustomerPage] = useState(1)
  const [productPage, setProductPage] = useState(1)
  const customFrom = range.preset === 'custom' ? (draftFrom ?? range.from) : range.from
  const customTo = range.preset === 'custom' ? (draftTo ?? range.to) : range.to

  const query = periodSearch(range)
  const customerQuery = `${query}&page=${String(customerPage)}&limit=${String(PAGE_SIZE)}`
  const productQuery = `${query}&page=${String(productPage)}&limit=${String(PAGE_SIZE)}`

  const overview = useQuery({
    queryKey: ['session', sessionKey, 'analytics', 'overview', range.from, range.to],
    queryFn: ({ signal }) => fetchAnalyticsOverview(query, signal),
    enabled: Boolean(user),
  })
  const timeline = useQuery({
    queryKey: ['session', sessionKey, 'analytics', 'timeline', range.from, range.to],
    queryFn: ({ signal }) => fetchAnalyticsTimeline(query, signal),
    enabled: Boolean(user),
  })
  const customers = useQuery({
    queryKey: ['session', sessionKey, 'analytics', 'customers', range.from, range.to, customerPage],
    queryFn: ({ signal }) => fetchAnalyticsCustomers(customerQuery, signal),
    enabled: Boolean(user),
  })
  const products = useQuery({
    queryKey: ['session', sessionKey, 'analytics', 'products', range.from, range.to, productPage],
    queryFn: ({ signal }) => fetchAnalyticsProducts(productQuery, signal),
    enabled: Boolean(user),
  })

  function applyPreset(preset: Exclude<PeriodPreset, 'custom'>) {
    const next = rangeFromPreset(preset)
    setDraftFrom(null)
    setDraftTo(null)
    setCustomerPage(1)
    setProductPage(1)
    setSearchParams({ range: next.preset, from: next.from, to: next.to })
  }

  function applyCustom(from: string, to: string) {
    setDraftFrom(from)
    setDraftTo(to)
    if (isValidYmd(from) && isValidYmd(to) && compareYmd(from, to) <= 0) {
      setCustomerPage(1)
      setProductPage(1)
      setSearchParams({ range: 'custom', from, to })
    }
  }

  return (
    <main className="w-full px-6 py-6 md:px-8 md:py-8">
      <PeriodFilter
        range={range}
        customFrom={customFrom}
        customTo={customTo}
        onPreset={applyPreset}
        onCustomFrom={(value) => applyCustom(value, customTo)}
        onCustomTo={(value) => applyCustom(customFrom, value)}
      />

      <div className="mt-8 space-y-8">
        <section aria-labelledby="indicadores-titulo">
          <h2 id="indicadores-titulo" className="mb-3 text-sm font-semibold tracking-tight text-app-text">
            Indicadores do período
          </h2>
          {overview.isError ? (
            <ErrorState message={queryErrorMessage(overview.error)} onRetry={() => void overview.refetch()} />
          ) : (
            <OverviewMetrics data={overview.data} loading={overview.isPending} />
          )}
        </section>

        {timeline.isError ? (
          <ErrorState message={queryErrorMessage(timeline.error)} onRetry={() => void timeline.refetch()} />
        ) : (
          <SalesChart from={range.from} to={range.to} points={timeline.data?.data} loading={timeline.isPending} />
        )}

        <div className="grid gap-6 xl:grid-cols-2">
          {customers.isError ? (
            <ErrorState message={queryErrorMessage(customers.error)} onRetry={() => void customers.refetch()} />
          ) : (
            <RankTable
              title="Desempenho por cliente"
              emptyTitle="Nenhum cliente no período."
              loading={customers.isPending}
              rowKey={(row) => row.customerId}
              rows={customers.data?.data}
              pagination={customers.data?.pagination}
              onPageChange={setCustomerPage}
              columns={[
                { key: 'name', header: 'Cliente', render: (row) => row.customerName },
                {
                  key: 'count',
                  header: 'Compras',
                  align: 'right',
                  render: (row) => formatInteger(row.purchaseCount),
                },
                {
                  key: 'total',
                  header: 'Valor total',
                  align: 'right',
                  render: (row) => formatMoney(row.totalPurchaseAmount),
                },
                {
                  key: 'avg',
                  header: 'Ticket médio',
                  align: 'right',
                  render: (row) => formatMoney(row.averagePurchaseAmount),
                },
              ]}
            />
          )}

          {products.isError ? (
            <ErrorState message={queryErrorMessage(products.error)} onRetry={() => void products.refetch()} />
          ) : (
            <RankTable
              title="Desempenho por produto"
              emptyTitle="Nenhum produto no período."
              loading={products.isPending}
              rowKey={(row) => row.productId}
              rows={products.data?.data}
              pagination={products.data?.pagination}
              onPageChange={setProductPage}
              columns={[
                { key: 'name', header: 'Produto', render: (row) => row.productName },
                {
                  key: 'purchases',
                  header: 'Compras',
                  align: 'right',
                  render: (row) => formatInteger(row.purchaseCount),
                },
                {
                  key: 'units',
                  header: 'Unidades',
                  align: 'right',
                  render: (row) => formatInteger(row.totalQuantity),
                },
                {
                  key: 'gross',
                  header: 'Valor bruto total',
                  align: 'right',
                  render: (row) => formatMoney(row.totalPurchaseAmount),
                },
                {
                  key: 'avg',
                  header: 'Média por compra',
                  align: 'right',
                  render: (row) => formatMoney(row.averagePurchaseAmount),
                },
              ]}
            />
          )}
        </div>
      </div>
    </main>
  )
}
