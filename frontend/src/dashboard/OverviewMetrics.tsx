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
    <div className="rounded-app-card border border-app-border bg-white p-5 shadow-app-kpi">
      <p className="text-[11px] font-medium tracking-[0.08em] text-app-muted uppercase">{label}</p>
      <p
        className={`mt-3 tabular leading-none tracking-tight ${
          emphasis ? 'text-[28px] font-semibold text-app-primary' : 'text-[22px] font-medium text-app-text'
        }`}
      >
        {value}
      </p>
      {hint ? <p className="mt-2 text-xs leading-4 text-app-muted">{hint}</p> : null}
    </div>
  )
}

export function OverviewMetrics({ data, loading }: OverviewMetricsProps) {
  if (loading) {
    return (
      <div className="grid gap-3">
        <div className="grid gap-3 md:grid-cols-4">
          <Skeleton className="h-28 rounded-app-card" />
          <Skeleton className="h-28 rounded-app-card" />
          <Skeleton className="h-28 rounded-app-card" />
          <Skeleton className="h-28 rounded-app-card" />
        </div>
        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
          <Skeleton className="h-24 rounded-app-card" />
          <Skeleton className="h-24 rounded-app-card" />
          <Skeleton className="h-24 rounded-app-card" />
          <Skeleton className="h-24 rounded-app-card" />
          <Skeleton className="h-24 rounded-app-card" />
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
