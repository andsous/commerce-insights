import { LayoutDashboard, ShoppingBag } from 'lucide-react'
import { NavLink } from 'react-router-dom'

const links = [
  { to: '/', label: 'Visão geral', icon: LayoutDashboard, end: true },
  { to: '/compras', label: 'Compras', icon: ShoppingBag, end: false },
] as const

type SidebarProps = {
  id?: string
  onNavigate?: () => void
}

export function Sidebar({ id = 'app-sidebar', onNavigate }: SidebarProps) {
  return (
    <aside
      id={id}
      className="flex h-full w-60 shrink-0 flex-col border-r border-app-border bg-app-surface"
    >
      <div className="border-b border-app-border px-4 py-4">
        <p className="text-sm font-semibold tracking-tight text-app-text">Commerce Insights</p>
      </div>
      <nav aria-label="Principal" className="flex flex-col gap-1 p-3">
        {links.map((link) => {
          const Icon = link.icon
          return (
            <NavLink
              key={link.to}
              to={link.to}
              end={link.end}
              onClick={onNavigate}
              className={({ isActive }) =>
                `flex items-center gap-2 rounded-md px-3 py-2 text-sm ${
                  isActive
                    ? 'bg-app-bg font-medium text-app-text'
                    : 'text-app-muted hover:bg-app-bg hover:text-app-text'
                }`
              }
            >
              <Icon className="size-4 shrink-0" aria-hidden="true" />
              {link.label}
            </NavLink>
          )
        })}
      </nav>
    </aside>
  )
}
