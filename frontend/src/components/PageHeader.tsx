import { ChevronRight } from 'lucide-react'
import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'

export type Crumb = {
  label: string
  to?: string
}

type PageHeaderProps = {
  title: string
  crumbs: Crumb[]
  leading?: ReactNode
  children?: ReactNode
}

export function PageHeader({ title, crumbs, leading, children }: PageHeaderProps) {
  return (
    <header className="flex h-16 shrink-0 items-center gap-4 border-b border-app-border bg-app-surface px-4 md:px-8">
      {leading}
      <div className="min-w-0 flex-1">
        <nav aria-label="Trilha" className="flex items-center gap-1 text-xs text-app-muted">
          {crumbs.map((crumb, index) => {
            const last = index === crumbs.length - 1
            return (
              <span key={`${crumb.label}-${index}`} className="flex min-w-0 items-center gap-1">
                {index > 0 ? <ChevronRight className="size-3 shrink-0" aria-hidden="true" /> : null}
                {crumb.to && !last ? (
                  <Link to={crumb.to} className="truncate hover:text-app-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-accent">
                    {crumb.label}
                  </Link>
                ) : (
                  <span className={last ? 'truncate text-app-text' : 'truncate'}>{crumb.label}</span>
                )}
              </span>
            )
          })}
        </nav>
        <h1 className="truncate text-base font-semibold text-app-text">{title}</h1>
      </div>
      {children ? <div className="hidden items-center gap-2 lg:flex">{children}</div> : null}
    </header>
  )
}
