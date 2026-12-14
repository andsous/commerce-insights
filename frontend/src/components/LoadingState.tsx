import { LoaderCircle } from 'lucide-react'

type LoadingStateProps = {
  label?: string
}

export function LoadingState({ label = 'Carregando.' }: LoadingStateProps) {
  return (
    <p className="flex items-center gap-2 text-sm text-app-muted" role="status">
      <LoaderCircle className="size-4 shrink-0 animate-spin" aria-hidden="true" />
      {label}
    </p>
  )
}
