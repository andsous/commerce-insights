import type { ReactNode } from 'react'
import { Button } from '../components/Button'
import { Input } from '../components/Input'
import {
  activeFilterCount,
  hasComplementaryFilters,
  type PurchaseQuery,
} from './query'

type PurchaseFiltersProps = {
  draft: PurchaseQuery
  applied: PurchaseQuery
  onChange: (patch: Partial<PurchaseQuery>) => void
  onApply: () => void
  onClear: () => void
}

export function PurchaseFilters({ draft, applied, onChange, onApply, onClear }: PurchaseFiltersProps) {
  const active = activeFilterCount(applied)

  return (
    <form
      className="rounded-app-card border border-app-border bg-app-surface p-4"
      onSubmit={(event) => {
        event.preventDefault()
        onApply()
      }}
    >
      <div className="flex flex-wrap items-end gap-3">
        <Field label="Referência">
          <Input
            value={draft.referenceCode}
            onChange={(event) => onChange({ referenceCode: event.target.value })}
            autoComplete="off"
          />
        </Field>
        <Field label="Cliente">
          <Input
            value={draft.customerName}
            onChange={(event) => onChange({ customerName: event.target.value })}
            autoComplete="off"
          />
        </Field>
        <Field label="Data inicial">
          <Input
            type="date"
            value={draft.dateFrom}
            onChange={(event) => onChange({ dateFrom: event.target.value })}
          />
        </Field>
        <Field label="Data final">
          <Input
            type="date"
            value={draft.dateTo}
            onChange={(event) => onChange({ dateTo: event.target.value })}
          />
        </Field>
        <div className="flex flex-wrap items-center gap-2">
          <Button type="submit" variant="primary">
            Aplicar filtros
          </Button>
          <Button type="button" onClick={onClear}>
            Limpar filtros
          </Button>
        </div>
      </div>
      <details className="mt-3" open={hasComplementaryFilters(applied) || hasComplementaryFilters(draft)}>
        <summary className="cursor-pointer text-sm text-app-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary">
          Filtros complementares
        </summary>
        <div className="mt-3 flex flex-wrap items-end gap-3">
          <Field label="E-mail">
            <Input
              type="email"
              value={draft.customerEmail}
              onChange={(event) => onChange({ customerEmail: event.target.value })}
              autoComplete="off"
            />
          </Field>
          <Field label="CPF">
            <Input
              value={draft.customerCpf}
              onChange={(event) => onChange({ customerCpf: event.target.value })}
              inputMode="numeric"
              autoComplete="off"
            />
          </Field>
          <Field label="Valor mínimo">
            <Input
              value={draft.amountMin}
              onChange={(event) => onChange({ amountMin: event.target.value })}
              inputMode="decimal"
            />
          </Field>
          <Field label="Valor máximo">
            <Input
              value={draft.amountMax}
              onChange={(event) => onChange({ amountMax: event.target.value })}
              inputMode="decimal"
            />
          </Field>
        </div>
      </details>
      {active > 0 ? (
        <p className="mt-3 text-xs text-app-muted">
          {active === 1 ? '1 filtro ativo' : `${String(active)} filtros ativos`}
        </p>
      ) : null}
    </form>
  )
}

function Field({ label, children }: { label: string; children: ReactNode }) {
  return (
    <label className="min-w-[10rem] flex-1 text-[11px] font-medium tracking-[0.06em] text-app-muted uppercase">
      {label}
      <span className="mt-1 block">{children}</span>
    </label>
  )
}
