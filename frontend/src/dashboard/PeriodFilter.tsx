import { Button } from '../components/Button'
import { Input } from '../components/Input'
import type { DateRange, PeriodPreset } from '../lib/period'
import { compareYmd, isValidYmd } from '../lib/period'

const presets: { id: Exclude<PeriodPreset, 'custom'>; label: string }[] = [
  { id: 'today', label: 'Hoje' },
  { id: '7d', label: 'Últimos 7 dias' },
  { id: '30d', label: 'Últimos 30 dias' },
  { id: 'month', label: 'Este mês' },
]

type PeriodFilterProps = {
  range: DateRange
  customFrom: string
  customTo: string
  onPreset: (preset: Exclude<PeriodPreset, 'custom'>) => void
  onCustomFrom: (value: string) => void
  onCustomTo: (value: string) => void
}

export function PeriodFilter({
  range,
  customFrom,
  customTo,
  onPreset,
  onCustomFrom,
  onCustomTo,
}: PeriodFilterProps) {
  const customInvalid =
    customFrom !== '' &&
    customTo !== '' &&
    (!isValidYmd(customFrom) || !isValidYmd(customTo) || compareYmd(customFrom, customTo) > 0)

  return (
    <div className="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <p className="text-[11px] font-medium tracking-[0.08em] text-app-muted uppercase">Período de análise</p>
        <div className="mt-2 flex flex-wrap gap-2">
          {presets.map((preset) => {
            const active = range.preset === preset.id
            return (
              <Button
                key={preset.id}
                aria-pressed={active}
                variant={active ? 'primary' : 'default'}
                onClick={() => onPreset(preset.id)}
              >
                {preset.label}
              </Button>
            )
          })}
        </div>
      </div>
      <fieldset className="flex flex-wrap items-end gap-2">
        <legend className="sr-only">Período personalizado</legend>
        <label className="text-sm text-app-muted">
          De
          <Input
            type="date"
            className={`mt-1 w-[10.5rem] ${range.preset === 'custom' ? 'border-app-primary' : ''}`}
            value={customFrom}
            onChange={(event) => onCustomFrom(event.target.value)}
          />
        </label>
        <label className="text-sm text-app-muted">
          Até
          <Input
            type="date"
            className={`mt-1 w-[10.5rem] ${range.preset === 'custom' ? 'border-app-primary' : ''}`}
            value={customTo}
            onChange={(event) => onCustomTo(event.target.value)}
          />
        </label>
      </fieldset>
      {customInvalid ? (
        <p className="text-sm text-app-text" role="alert">
          Informe um intervalo válido, com data inicial anterior ou igual à final.
        </p>
      ) : null}
    </div>
  )
}
