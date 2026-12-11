import { afterEach, describe, expect, it, vi } from 'vitest'
import {
  addCalendarDays,
  isValidYmd,
  parsePeriodSearch,
  rangeFromPreset,
  todayInSaoPaulo,
} from './period'

describe('Sao Paulo calendar intervals', () => {
  afterEach(() => {
    vi.useRealTimers()
  })

  it('resolves today in America/Sao_Paulo across UTC midnight', () => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date('2026-12-11T02:30:00.000Z'))
    expect(todayInSaoPaulo()).toBe('2026-12-10')

    vi.setSystemTime(new Date('2026-12-11T04:00:00.000Z'))
    expect(todayInSaoPaulo()).toBe('2026-12-11')
  })

  it('builds presets relative to a Sao Paulo calendar day', () => {
    const today = '2026-12-11'

    expect(rangeFromPreset('today', today)).toEqual({ preset: 'today', from: today, to: today })
    expect(rangeFromPreset('7d', today)).toEqual({ preset: '7d', from: '2026-12-05', to: today })
    expect(rangeFromPreset('30d', today)).toEqual({ preset: '30d', from: '2026-11-12', to: today })
    expect(rangeFromPreset('month', today)).toEqual({ preset: 'month', from: '2026-12-01', to: today })
  })

  it('rejects inverted and invalid custom intervals', () => {
    expect(isValidYmd('2026-02-30')).toBe(false)
    expect(isValidYmd('2026-12-11')).toBe(true)

    const invalid = parsePeriodSearch(new URLSearchParams('range=custom&from=2026-12-11&to=2026-12-01'))
    expect(invalid.preset).toBe('30d')

    const valid = parsePeriodSearch(new URLSearchParams('range=custom&from=2026-09-13&to=2026-12-11'))
    expect(valid).toEqual({ preset: 'custom', from: '2026-09-13', to: '2026-12-11' })
  })

  it('adds calendar days without UTC drift', () => {
    expect(addCalendarDays('2026-03-01', -1)).toBe('2026-02-28')
  })
})
