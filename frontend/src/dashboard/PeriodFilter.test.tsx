import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { PeriodFilter } from './PeriodFilter'

describe('PeriodFilter', () => {
  it('emits presets and warns on inverted custom dates', async () => {
    const user = userEvent.setup()
    const onPreset = vi.fn()
    const onCustomFrom = vi.fn()
    const onCustomTo = vi.fn()

    const { rerender } = render(
      <PeriodFilter
        range={{ preset: '30d', from: '2026-11-12', to: '2026-12-11' }}
        customFrom="2026-11-12"
        customTo="2026-12-11"
        onPreset={onPreset}
        onCustomFrom={onCustomFrom}
        onCustomTo={onCustomTo}
      />,
    )

    expect(screen.getByRole('button', { name: 'Últimos 30 dias' })).toHaveAttribute('aria-pressed', 'true')
    await user.click(screen.getByRole('button', { name: 'Hoje' }))
    expect(onPreset).toHaveBeenCalledWith('today')

    rerender(
      <PeriodFilter
        range={{ preset: 'custom', from: '2026-12-11', to: '2026-12-01' }}
        customFrom="2026-12-11"
        customTo="2026-12-01"
        onPreset={onPreset}
        onCustomFrom={onCustomFrom}
        onCustomTo={onCustomTo}
      />,
    )

    expect(screen.getByRole('alert')).toHaveTextContent('Informe um intervalo válido')
  })
})
