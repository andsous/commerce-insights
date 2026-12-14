import { Menu, X } from 'lucide-react'
import { useState } from 'react'
import { Outlet, useLocation, useParams } from 'react-router-dom'
import { Button } from './Button'
import { PageHeader, type Crumb } from './PageHeader'
import { Sidebar } from './Sidebar'

function pageMeta(pathname: string, search: string, id: string | undefined): { title: string; crumbs: Crumb[] } {
  if (pathname.startsWith('/compras/') && id) {
    return {
      title: 'Detalhe da compra',
      crumbs: [
        { label: 'Compras', to: `/compras${search}` },
        { label: 'Detalhe da compra' },
      ],
    }
  }

  if (pathname.startsWith('/compras')) {
    return {
      title: 'Compras',
      crumbs: [{ label: 'Compras' }],
    }
  }

  return {
    title: 'Visão geral',
    crumbs: [{ label: 'Visão geral' }],
  }
}

export function AppLayout() {
  const [open, setOpen] = useState(false)
  const location = useLocation()
  const params = useParams()
  const meta = pageMeta(location.pathname, location.search, params.id)

  return (
    <div className="flex h-full bg-app-bg text-app-text">
      <div className="hidden h-full min-h-0 shrink-0 overflow-visible p-3 pr-0 md:block">
        <Sidebar />
      </div>
      {open ? (
        <div className="fixed inset-0 z-40 md:hidden">
          <button
            type="button"
            className="absolute inset-0 bg-black/40"
            aria-label="Fechar menu"
            onClick={() => setOpen(false)}
          />
          <div className="relative z-50 h-full w-[264px] overflow-visible p-3">
            <Sidebar onNavigate={() => setOpen(false)} />
          </div>
        </div>
      ) : null}
      <div className="flex min-h-0 min-w-0 flex-1 flex-col">
        <PageHeader
          title={meta.title}
          crumbs={meta.crumbs}
          leading={
            <Button
              className="md:hidden"
              aria-expanded={open}
              aria-controls="app-sidebar"
              onClick={() => setOpen((current) => !current)}
            >
              {open ? <X className="size-4" aria-hidden="true" /> : <Menu className="size-4" aria-hidden="true" />}
              <span className="ml-2">Menu</span>
            </Button>
          }
        />
        <div className="min-h-0 flex-1 overflow-auto">
          <Outlet />
        </div>
      </div>
    </div>
  )
}
