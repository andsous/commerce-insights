import { describe, expect, it } from 'vitest'
import { formatDateTime, formatDayMonth, formatIsoDate, formatMoney, formatInteger } from './format'

function compact(value: string): string {
  return value.replace(/\s/g, ' ')
}

describe('formatMoney', () => {
  it('formats BRL with two decimal places', () => {
    expect(compact(formatMoney('159.70'))).toBe('R$ 159,70')
    expect(compact(formatMoney('0.00'))).toBe('R$ 0,00')
    expect(compact(formatMoney('104513.48'))).toBe('R$ 104.513,48')
  })
})

describe('formatInteger', () => {
  it('formats thousands in pt-BR', () => {
    expect(formatInteger(203)).toBe('203')
    expect(formatInteger(1003).replace(/\s/g, '.')).toMatch(/1.003/)
  })
})

describe('date formatting', () => {
  it('formats ISO dates as dd/MM/yyyy without timezone shift', () => {
    expect(formatIsoDate('2026-12-11')).toBe('11/12/2026')
    expect(formatDayMonth('2026-09-13')).toBe('13/09')
  })

  it('formats instants in America/Sao_Paulo', () => {
    expect(formatDateTime('2026-12-11T12:00:00+00:00')).toMatch(/11\/12\/2026/)
    expect(formatDateTime('2026-12-11T12:00:00+00:00')).toMatch(/09:00/)
    expect(formatDateTime('2026-12-11T02:30:00Z')).toMatch(/10\/12\/2026/)
  })
})
