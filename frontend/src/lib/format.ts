const moneyFormatter = new Intl.NumberFormat('pt-BR', {
  style: 'currency',
  currency: 'BRL',
})

const integerFormatter = new Intl.NumberFormat('pt-BR')

const dateFormatter = new Intl.DateTimeFormat('pt-BR', {
  timeZone: 'UTC',
  day: '2-digit',
  month: '2-digit',
  year: 'numeric',
})

export function formatMoney(value: string): string {
  return moneyFormatter.format(Number(value))
}

export function formatInteger(value: number): string {
  return integerFormatter.format(value)
}

export function formatIsoDate(value: string): string {
  const day = value.slice(0, 10)
  return dateFormatter.format(new Date(`${day}T00:00:00Z`))
}

export function moneyToNumber(value: string): number {
  return Number(value)
}
