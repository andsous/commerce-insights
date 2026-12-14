import { useMemo, useState } from 'react'
import { CartesianGrid, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts'
import type { AnalyticsTimelinePoint } from '../api/types'
import { Select } from '../components/Select'
import { Skeleton } from '../components/Skeleton'
import { formatDayMonth, formatInteger, formatIsoDate, formatMoney, moneyToNumber } from '../lib/format'
import { enumerateDays } from '../lib/period'

type SeriesKey = 'amount' | 'count' | 'discount'

type SalesChartProps = {
  from: string
  to: string
  points?: AnalyticsTimelinePoint[]
  loading: boolean
}

type ChartRow = {
  date: string
  amount: number
  count: number
  discount: number
}

export function SalesChart({ from, to, points, loading }: SalesChartProps) {
  const [series, setSeries] = useState<SeriesKey>('amount')
  const rows = useMemo(() => fillDays(from, to, points ?? []), [from, to, points])

  if (loading) {
    return <Skeleton className="h-[280px] rounded-app-card" />
  }

  return (
    <section className="rounded-app-card border border-app-border bg-app-surface p-5">
      <div className="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h2 className="text-sm font-semibold tracking-tight text-app-text">Evolução no período</h2>
        <label className="flex items-center gap-2 text-sm text-app-muted">
          Série
          <Select
            className="w-52"
            value={series}
            onChange={(event) => {
              const value = event.target.value
              if (value === 'amount' || value === 'count' || value === 'discount') {
                setSeries(value)
              }
            }}
          >
            <option value="amount">Valor líquido das compras</option>
            <option value="count">Quantidade de compras</option>
            <option value="discount">Descontos</option>
          </Select>
        </label>
      </div>
      <div className="h-[280px] w-full">
        <ResponsiveContainer width="100%" height="100%">
          <LineChart data={rows} margin={{ top: 8, right: 8, left: 8, bottom: 0 }}>
            <CartesianGrid stroke="#E4E7EC" vertical={false} />
            <XAxis
              dataKey="date"
              tickFormatter={formatDayMonth}
              tick={{ fill: '#667085', fontSize: 11 }}
              axisLine={{ stroke: '#E4E7EC' }}
              tickLine={false}
            />
            <YAxis
              tickFormatter={(value: number) => (series === 'count' ? formatInteger(value) : compactMoney(value))}
              tick={{ fill: '#667085', fontSize: 11 }}
              axisLine={false}
              tickLine={false}
              width={72}
            />
            <Tooltip
              contentStyle={{
                border: '1px solid #E4E7EC',
                borderRadius: 8,
                color: '#182230',
                fontSize: 12,
              }}
              labelFormatter={(label) => formatIsoDate(String(label))}
              formatter={(value) => formatTooltip(series, Number(value ?? 0))}
            />
            <Line type="linear" dataKey={series} stroke="#263D63" strokeWidth={2} dot={false} activeDot={{ r: 3, fill: '#B49B65', stroke: '#263D63' }} />
          </LineChart>
        </ResponsiveContainer>
      </div>
    </section>
  )
}

function fillDays(from: string, to: string, points: AnalyticsTimelinePoint[]): ChartRow[] {
  const byDate = new Map(points.map((point) => [point.date, point]))

  return enumerateDays(from, to).map((date) => {
    const point = byDate.get(date)

    return {
      date,
      amount: moneyToNumber(point?.totalPurchaseAmount ?? '0.00'),
      count: point?.purchaseCount ?? 0,
      discount: moneyToNumber(point?.totalDiscount ?? '0.00'),
    }
  })
}

function compactMoney(value: number): string {
  return new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    maximumFractionDigits: 0,
  }).format(value)
}

function formatTooltip(series: SeriesKey, value: number): [string, string] {
  if (series === 'count') {
    return [formatInteger(value), 'Compras']
  }

  if (series === 'discount') {
    return [formatMoney(value.toFixed(2)), 'Descontos']
  }

  return [formatMoney(value.toFixed(2)), 'Valor líquido']
}
