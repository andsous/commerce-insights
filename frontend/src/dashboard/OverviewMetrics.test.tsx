import { render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { formatInteger } from '../lib/format'
import { OverviewMetrics } from './OverviewMetrics'

const overview = {
  purchaseCount: 203,
  totalPurchaseAmount: '104513.48',
  averagePurchaseAmount: '514.84',
  totalDiscount: '2181.82',
  averageDiscount: '10.75',
  totalProductAmount: '106655.30',
  averageProductAmount: '106.34',
  totalQuantity: 1003,
  customerCount: 42,
}

describe('OverviewMetrics', () => {
  it('renders the eleven commercial indicators', () => {
    render(<OverviewMetrics data={overview} loading={false} />)

    expect(screen.getByText('Valor líquido das compras')).toBeInTheDocument()
    expect(screen.getByText('Compras')).toBeInTheDocument()
    expect(screen.getByText('Ticket médio')).toBeInTheDocument()
    expect(screen.getByText('Descontos')).toBeInTheDocument()
    expect(screen.getByText('Desconto médio')).toBeInTheDocument()
    expect(screen.getByText('Valor bruto dos produtos')).toBeInTheDocument()
    expect(screen.getByText('Média por unidade')).toBeInTheDocument()
    expect(screen.getByText('Unidades vendidas')).toBeInTheDocument()
    expect(screen.getByText('Clientes únicos')).toBeInTheDocument()
    expect(screen.getByText((content) => content.includes('104.513,48'))).toBeInTheDocument()
    expect(screen.getByText(formatInteger(203))).toBeInTheDocument()
    expect(screen.getByText(formatInteger(1003))).toBeInTheDocument()
  })

  it('does not show indicators while loading', () => {
    render(<OverviewMetrics loading={true} />)
    expect(screen.queryByText('Valor líquido das compras')).not.toBeInTheDocument()
    expect(screen.queryByText('Clientes únicos')).not.toBeInTheDocument()
  })
})
