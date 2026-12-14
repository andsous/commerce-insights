import { Eye, EyeOff, Lock, Mail } from 'lucide-react'
import { useMemo, useState, type FormEvent } from 'react'
import { Navigate, useLocation, useSearchParams } from 'react-router-dom'
import { ApiError } from '../api/client'
import { useAuth } from '../auth/useAuth'
import { safeInternalPath } from '../auth/safeRedirect'
import { Button } from '../components/Button'
import { LoadingState } from '../components/LoadingState'

type FieldErrors = {
  email?: string
  password?: string
}

function loginFailureMessage(error: unknown): string {
  if (error instanceof ApiError) {
    if (error.status === 401) {
      return 'Credenciais inválidas.'
    }

    if (error.status === 403) {
      return 'Token CSRF inválido.'
    }

    if (error.status === 429) {
      return 'Muitas tentativas. Tente novamente mais tarde.'
    }

    if (error.status === 0) {
      return 'Falha de comunicação com o backend.'
    }

    return error.message
  }

  return 'Falha de comunicação com o backend.'
}

function isEmailValid(value: string): boolean {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
}

export function LoginPage() {
  const { status, login, loginPending } = useAuth()
  const location = useLocation()
  const [searchParams] = useSearchParams()
  const destination = useMemo(
    () => safeInternalPath(searchParams.get('from')),
    [searchParams],
  )
  const expiredNotice =
    status === 'expired' || Boolean((location.state as { expired?: boolean } | null)?.expired)

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [fieldErrors, setFieldErrors] = useState<FieldErrors>({})
  const [formError, setFormError] = useState<string | null>(null)

  if (status === 'verifying') {
    return (
      <div className="flex h-full items-center justify-center bg-app-bg">
        <LoadingState label="Verificando sessão." />
      </div>
    )
  }

  if (status === 'authenticated') {
    return <Navigate to={destination} replace />
  }

  async function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    if (loginPending) {
      return
    }

    const nextErrors: FieldErrors = {}
    const trimmedEmail = email.trim()
    if (trimmedEmail === '') {
      nextErrors.email = 'Informe o e-mail.'
    } else if (!isEmailValid(trimmedEmail)) {
      nextErrors.email = 'Informe um e-mail válido.'
    }

    if (password === '') {
      nextErrors.password = 'Informe a senha.'
    }

    setFieldErrors(nextErrors)
    setFormError(null)
    if (nextErrors.email || nextErrors.password) {
      return
    }

    try {
      await login(trimmedEmail, password)
    } catch (error) {
      setFormError(loginFailureMessage(error))
    }
  }

  return (
    <div className="flex min-h-full bg-app-bg">
      <aside className="hidden w-[42%] shrink-0 flex-col justify-between bg-app-primary px-12 py-12 text-white lg:flex">
        <div>
          <span className="flex size-14 items-center justify-center border border-app-accent text-[18px] font-semibold tracking-[0.2em] text-app-accent">
            CI
          </span>
          <p className="mt-10 text-xs font-medium tracking-[0.2em] text-app-accent uppercase">Commerce Insights</p>
          <h1 className="mt-3 max-w-sm text-[2rem] leading-tight font-semibold tracking-tight">
            Indicadores comerciais com sessão autenticada.
          </h1>
          <p className="mt-4 max-w-sm text-sm leading-6 text-white/80">
            Acesso restrito à operação. Utilize as credenciais provisionadas pela administração.
          </p>
        </div>
        <p className="text-xs text-white/60">Arctron · ambiente interno</p>
      </aside>

      <main className="flex min-h-full min-w-0 flex-1 items-start justify-center overflow-auto px-4 py-8 sm:items-center sm:px-8">
        <div className="w-full max-w-[420px]">
          <div className="mb-8 flex items-center gap-3 lg:hidden">
            <span className="flex size-10 items-center justify-center border border-app-accent text-[12px] font-semibold tracking-[0.16em] text-app-accent">
              CI
            </span>
            <div>
              <p className="text-sm font-semibold text-app-text">Commerce Insights</p>
              <p className="text-xs text-app-muted">Acesso autenticado</p>
            </div>
          </div>

          <section className="rounded-app-card border border-app-border bg-white p-6 shadow-app-kpi sm:p-8">
            <h2 className="text-xl font-semibold tracking-tight text-app-text">Entrar</h2>
            <p className="mt-1 text-sm text-app-muted">Informe e-mail e senha para continuar.</p>

            {expiredNotice && formError === null ? (
              <p className="mt-4 text-sm text-app-text" role="status">
                Sua sessão expirou. Entre novamente para continuar.
              </p>
            ) : null}

            {formError ? (
              <p className="mt-4 text-sm text-app-text" role="alert" id="login-form-error">
                {formError}
              </p>
            ) : null}

            <form className="mt-6 space-y-4" onSubmit={(event) => void onSubmit(event)} noValidate>
              <div>
                <label htmlFor="login-email" className="mb-1.5 block text-sm font-medium text-app-text">
                  E-mail
                </label>
                <div className="relative">
                  <Mail className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-app-muted" aria-hidden="true" />
                  <input
                    id="login-email"
                    name="email"
                    type="email"
                    autoComplete="email"
                    inputMode="email"
                    value={email}
                    disabled={loginPending}
                    aria-invalid={fieldErrors.email ? true : undefined}
                    aria-describedby={fieldErrors.email ? 'login-email-error' : undefined}
                    onChange={(event) => setEmail(event.target.value)}
                    className="h-12 w-full rounded-lg border border-app-border bg-white pr-3 pl-10 text-sm text-app-text placeholder:text-app-muted transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary disabled:cursor-not-allowed disabled:opacity-50"
                  />
                </div>
                {fieldErrors.email ? (
                  <p id="login-email-error" className="mt-1.5 text-sm text-app-text" role="alert">
                    {fieldErrors.email}
                  </p>
                ) : null}
              </div>

              <div>
                <label htmlFor="login-password" className="mb-1.5 block text-sm font-medium text-app-text">
                  Senha
                </label>
                <div className="relative">
                  <Lock className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-app-muted" aria-hidden="true" />
                  <input
                    id="login-password"
                    name="password"
                    type={showPassword ? 'text' : 'password'}
                    autoComplete="current-password"
                    value={password}
                    disabled={loginPending}
                    aria-invalid={fieldErrors.password ? true : undefined}
                    aria-describedby={fieldErrors.password ? 'login-password-error' : undefined}
                    onChange={(event) => setPassword(event.target.value)}
                    className="h-12 w-full rounded-lg border border-app-border bg-white pr-12 pl-10 text-sm text-app-text placeholder:text-app-muted transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary disabled:cursor-not-allowed disabled:opacity-50"
                  />
                  <button
                    type="button"
                    className="absolute top-1/2 right-2 flex size-9 -translate-y-1/2 items-center justify-center rounded-md text-app-muted hover:text-app-text focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary"
                    onClick={() => setShowPassword((current) => !current)}
                    aria-pressed={showPassword}
                    aria-label={showPassword ? 'Ocultar senha' : 'Mostrar senha'}
                  >
                    {showPassword ? <EyeOff className="size-4" aria-hidden="true" /> : <Eye className="size-4" aria-hidden="true" />}
                  </button>
                </div>
                {fieldErrors.password ? (
                  <p id="login-password-error" className="mt-1.5 text-sm text-app-text" role="alert">
                    {fieldErrors.password}
                  </p>
                ) : null}
              </div>

              <Button
                type="submit"
                variant="primary"
                className="h-12 w-full"
                disabled={loginPending}
                aria-busy={loginPending}
              >
                {loginPending ? 'Entrando…' : 'Entrar'}
              </Button>
            </form>
          </section>
        </div>
      </main>
    </div>
  )
}
