export const SAO_PAULO = 'America/Sao_Paulo'

export type PeriodPreset = 'today' | '7d' | '30d' | 'month' | 'custom'

export type DateRange = {
  preset: PeriodPreset
  from: string
  to: string
}

export function todayInSaoPaulo(): string {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: SAO_PAULO,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date())
}

export function addCalendarDays(ymd: string, days: number): string {
  const [year, month, day] = ymd.split('-').map(Number)
  const utc = new Date(Date.UTC(year, month - 1, day + days))
  const nextYear = utc.getUTCFullYear()
  const nextMonth = String(utc.getUTCMonth() + 1).padStart(2, '0')
  const nextDay = String(utc.getUTCDate()).padStart(2, '0')

  return `${nextYear}-${nextMonth}-${nextDay}`
}

export function monthStart(ymd: string): string {
  return `${ymd.slice(0, 7)}-01`
}

export function isValidYmd(value: string): boolean {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    return false
  }

  const [year, month, day] = value.split('-').map(Number)
  const utc = new Date(Date.UTC(year, month - 1, day))

  return (
    utc.getUTCFullYear() === year &&
    utc.getUTCMonth() === month - 1 &&
    utc.getUTCDate() === day
  )
}

export function compareYmd(left: string, right: string): number {
  if (left === right) {
    return 0
  }

  return left < right ? -1 : 1
}

export function rangeFromPreset(preset: Exclude<PeriodPreset, 'custom'>, today = todayInSaoPaulo()): DateRange {
  if (preset === 'today') {
    return { preset, from: today, to: today }
  }

  if (preset === '7d') {
    return { preset, from: addCalendarDays(today, -6), to: today }
  }

  if (preset === 'month') {
    return { preset, from: monthStart(today), to: today }
  }

  return { preset: '30d', from: addCalendarDays(today, -29), to: today }
}

export function enumerateDays(from: string, to: string): string[] {
  const days: string[] = []
  let cursor = from

  while (compareYmd(cursor, to) <= 0) {
    days.push(cursor)
    cursor = addCalendarDays(cursor, 1)
  }

  return days
}

export function parsePeriodSearch(search: URLSearchParams): DateRange {
  const preset = search.get('range')
  const from = search.get('from') ?? ''
  const to = search.get('to') ?? ''

  if (preset === 'custom' && isValidYmd(from) && isValidYmd(to) && compareYmd(from, to) <= 0) {
    return { preset: 'custom', from, to }
  }

  if (preset === 'today' || preset === '7d' || preset === 'month') {
    return rangeFromPreset(preset)
  }

  return rangeFromPreset('30d')
}

export function periodSearch(range: DateRange): string {
  const params = new URLSearchParams({ dateFrom: range.from, dateTo: range.to })

  return params.toString()
}
