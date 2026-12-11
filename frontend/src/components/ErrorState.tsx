type ErrorStateProps = {
  message: string
}

export function ErrorState({ message }: ErrorStateProps) {
  return (
    <div className="rounded-md border border-app-border bg-app-surface px-4 py-4" role="alert">
      <p className="text-sm text-app-text">{message}</p>
    </div>
  )
}
