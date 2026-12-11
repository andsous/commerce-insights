import { Menu, X } from 'lucide-react'
import { useState } from 'react'
import { Outlet } from 'react-router-dom'
import { Button } from './Button'
import { Sidebar } from './Sidebar'

export function AppLayout() {
  const [open, setOpen] = useState(false)

  return (
    <div className="min-h-full bg-app-bg text-app-text">
      <div className="flex min-h-full">
        <div className="hidden md:block">
          <Sidebar />
        </div>
        {open ? (
          <div className="fixed inset-0 z-40 md:hidden">
            <button
              type="button"
              className="absolute inset-0 bg-app-text/20"
              aria-label="Fechar menu"
              onClick={() => setOpen(false)}
            />
            <div className="relative z-50 h-full w-60 bg-app-surface">
              <Sidebar onNavigate={() => setOpen(false)} />
            </div>
          </div>
        ) : null}
        <div className="flex min-w-0 flex-1 flex-col">
          <div className="flex items-center border-b border-app-border bg-app-surface px-4 py-2 md:hidden">
            <Button
              aria-expanded={open}
              aria-controls="app-sidebar"
              onClick={() => setOpen((current) => !current)}
            >
              {open ? <X className="size-4" aria-hidden="true" /> : <Menu className="size-4" aria-hidden="true" />}
              <span className="ml-2">Menu</span>
            </Button>
          </div>
          <Outlet />
        </div>
      </div>
    </div>
  )
}
