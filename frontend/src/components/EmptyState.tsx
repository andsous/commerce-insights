type EmptyStateProps = {
  title: string
  description?: string
}

export function EmptyState({ title, description }: EmptyStateProps) {
  return (
    <div className="rounded-lg border border-app-border bg-app-surface px-4 py-8">
      <p className="text-sm font-medium text-app-text">{title}</p>
      {description ? <p className="mt-1 text-sm text-app-muted">{description}</p> : null}
    </div>
  )
}
