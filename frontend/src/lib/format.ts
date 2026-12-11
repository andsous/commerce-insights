const moneyFormatter = new Intl.NumberFormat('pt-BR', {
  style: 'currency',
  currency: 'BRL',
})

const integerFormatter = new Intl.NumberFormat('pt-BR')

const dateTimeFormatter = new Intl.DateTimeFormat('pt-BR', {
  timeZone: 'America/Sao_Paulo',
  day: '2-digit',
  month: '2-digit',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

export function formatMoney(value: string): string {
  return moneyFormatter.format(Number(value))
}

export function formatInteger(value: number): string {
  return integerFormatter.format(value)
}

export function formatIsoDate(value: string): string {
  const day = value.slice(0, 10)
  const [year, month, date] = day.split('-')
  return `${date}/${month}/${year}`
}

export function formatDayMonth(value: string): string {
  const day = value.slice(0, 10)
  const [, month, date] = day.split('-')
  return `${date}/${month}`
}

export function formatDateTime(value: string): string {
  return dateTimeFormatter.format(new Date(value))
}

export function moneyToNumber(value: string): number {
  return Number(value)
}

export function formatLineSubtotal(quantity: number, unitPrice: string): string {
  return formatMoney((quantity * Number(unitPrice)).toFixed(2))
}

export function sourceLabel(source: string): string {
  if (source === 'woocommerce') {
    return 'WooCommerce'
  }

  if (source === 'api') {
    return 'API'
  }

  return source
}
