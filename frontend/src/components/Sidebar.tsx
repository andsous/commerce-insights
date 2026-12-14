import { LayoutDashboard, LogOut, ShoppingBag } from 'lucide-react'
import { NavLink, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/useAuth'

const links = [
  { to: '/', label: 'Visão geral', icon: LayoutDashboard, end: true },
  { to: '/compras', label: 'Compras', icon: ShoppingBag, end: false },
] as const

type SidebarProps = {
  id?: string
  onNavigate?: () => void
}

export function Sidebar({ id = 'app-sidebar', onNavigate }: SidebarProps) {
  const { user, logout, logoutPending, logoutError } = useAuth()
  const navigate = useNavigate()

  async function onLogout() {
    if (logoutPending) {
      return
    }

    try {
      await logout()
      onNavigate?.()
      void navigate('/login', { replace: true })
    } catch {
      // Logout stays pending until the session is invalidated; the error is shown below.
    }
  }

  return (
    <aside
      id={id}
      className="flex h-full min-h-0 w-[240px] shrink-0 flex-col overflow-hidden rounded-tr-app-sidebar rounded-br-app-sidebar bg-app-sidebar text-app-sidebar-text"
    >
      <div className="px-5 pt-6 pb-2">
        <div className="flex items-center gap-3">
          <span className="flex size-8 items-center justify-center text-[12px] font-semibold tracking-[0.16em] text-app-accent">
            CI
          </span>
          <div className="min-w-0">
            <p className="truncate text-[15px] leading-5 font-semibold tracking-tight text-white">Commerce Insights</p>
            <p className="mt-0.5 text-[11px] leading-4 text-app-sidebar-text">Compras e indicadores</p>
          </div>
        </div>
      </div>
      <nav aria-label="Principal" className="mt-4 flex flex-col gap-1 px-3 pb-5">
        {links.map((link) => {
          const Icon = link.icon
          return (
            <NavLink
              key={link.to}
              to={link.to}
              end={link.end}
              onClick={onNavigate}
              className={({ isActive }) =>
                `flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-sm transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white ${
                  isActive
                    ? 'bg-app-sidebar-active font-medium text-white shadow-[inset_2px_0_0_0_var(--color-app-accent)]'
                    : 'text-app-sidebar-text hover:bg-app-sidebar-hover hover:text-white'
                }`
              }
            >
              <Icon className="size-[18px] shrink-0" aria-hidden="true" />
              {link.label}
            </NavLink>
          )
        })}
      </nav>
      <div className="mt-auto border-t border-white/10 px-4 py-4">
        {user ? (
          <div className="min-w-0">
            <p className="truncate text-sm font-medium text-white">{user.name}</p>
            <p className="truncate text-xs text-app-sidebar-text">{user.email}</p>
          </div>
        ) : null}
        {logoutError ? (
          <p className="mt-2 text-xs text-white" role="alert">
            Não foi possível encerrar a sessão.
          </p>
        ) : null}
        <button
          type="button"
          onClick={() => void onLogout()}
          disabled={logoutPending}
          className="mt-3 inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg px-3 text-sm text-app-sidebar-text hover:bg-app-sidebar-hover hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white disabled:cursor-not-allowed disabled:opacity-50"
        >
          <LogOut className="size-4 shrink-0" aria-hidden="true" />
          {logoutPending ? 'Saindo…' : 'Sair'}
        </button>
      </div>
    </aside>
  )
}
