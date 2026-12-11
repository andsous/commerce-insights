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
      className="flex h-full w-[232px] shrink-0 flex-col bg-app-sidebar text-app-sidebar-text"
    >
      <div className="flex h-16 items-center gap-3 border-b border-white/10 px-5">
        <span className="flex size-8 items-center justify-center rounded-lg bg-white/10 text-xs font-semibold tracking-wide text-white">
          CI
        </span>
        <div>
          <p className="text-[15px] leading-5 font-semibold tracking-tight text-white">Commerce Insights</p>
          <p className="text-[11px] tracking-wide text-app-sidebar-text">Compras e indicadores</p>
        </div>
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
                `flex items-center gap-2 rounded-md px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white ${
                  isActive
                    ? 'bg-white/10 font-medium text-white'
                    : 'text-app-sidebar-text hover:bg-white/5 hover:text-white'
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
