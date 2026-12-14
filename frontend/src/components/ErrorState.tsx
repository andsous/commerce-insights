import { Button } from './Button'

type ErrorStateProps = {
  message: string
  onRetry?: () => void
}

export function ErrorState({ message, onRetry }: ErrorStateProps) {
  return (
    <div className="rounded-app-card border border-app-border bg-app-surface px-4 py-4" role="alert">
      <p className="text-sm text-app-text">{message}</p>
      {onRetry ? (
        <Button className="mt-3" onClick={onRetry}>
          Tentar novamente
        </Button>
      ) : null}
    </div>
  )
}
