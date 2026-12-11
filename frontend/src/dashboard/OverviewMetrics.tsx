import type { AnalyticsOverview } from '../api/types'
import { Skeleton } from '../components/Skeleton'
import { formatInteger, formatMoney } from '../lib/format'

type OverviewMetricsProps = {
  data?: AnalyticsOverview
  loading: boolean
}

function Metric({
  label,
  value,
  hint,
  emphasis = false,
}: {
  label: string
  value: string
  hint?: string
  emphasis?: boolean
}) {
  return (
    <div className="rounded-lg border border-app-border bg-app-surface p-4">
      <p className="text-xs font-medium tracking-wide text-app-muted uppercase">{label}</p>
      <p className={`mt-2 tabular text-app-text ${emphasis ? 'text-2xl font-semibold' : 'text-lg font-semibold'}`}>
        {value}
      </p>
      {hint ? <p className="mt-1 text-xs text-app-muted">{hint}</p> : null}
    </div>
  )
}

export function OverviewMetrics({ data, loading }: OverviewMetricsProps) {
  if (loading) {
    return (
      <div className="grid gap-3">
        <div className="grid gap-3 md:grid-cols-4">
          <Skeleton className="h-24 rounded-lg" />
          <Skeleton className="h-24 rounded-lg" />
          <Skeleton className="h-24 rounded-lg" />
          <Skeleton className="h-24 rounded-lg" />
        </div>
        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
          <Skeleton className="h-20 rounded-lg" />
          <Skeleton className="h-20 rounded-lg" />
          <Skeleton className="h-20 rounded-lg" />
          <Skeleton className="h-20 rounded-lg" />
          <Skeleton className="h-20 rounded-lg" />
        </div>
      </div>
    )
  }

  if (!data) {
    return null
  }

  return (
    <div className="grid gap-3">
      <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
        <Metric
          label="Valor líquido das compras"
          value={formatMoney(data.totalPurchaseAmount)}
          hint="Total das compras após desconto"
          emphasis
        />
        <Metric label="Compras" value={formatInteger(data.purchaseCount)} hint="Quantidade de compras" emphasis />
        <Metric label="Ticket médio" value={formatMoney(data.averagePurchaseAmount)} hint="Valor médio por compra" emphasis />
        <Metric label="Descontos" value={formatMoney(data.totalDiscount)} hint="Valor total de descontos" emphasis />
      </div>
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <Metric label="Desconto médio" value={formatMoney(data.averageDiscount)} hint="Valor médio de descontos" />
        <Metric
          label="Valor bruto dos produtos"
          value={formatMoney(data.totalProductAmount)}
          hint="Soma das unidades ao preço unitário bruto"
        />
        <Metric
          label="Média por unidade"
          value={formatMoney(data.averageProductAmount)}
          hint="Valor médio por unidade de produto"
        />
        <Metric label="Unidades vendidas" value={formatInteger(data.totalQuantity)} />
        <Metric label="Clientes únicos" value={formatInteger(data.customerCount)} />
      </div>
    </div>
  )
}
