import type { ButtonHTMLAttributes } from 'react'

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: 'default' | 'primary'
}

export function Button({ className = '', type = 'button', variant = 'default', ...props }: ButtonProps) {
  const palette =
    variant === 'primary'
      ? 'border-app-accent bg-app-accent text-white hover:bg-app-accent'
      : 'border-app-border bg-app-surface text-app-text hover:bg-app-bg'

  return (
    <button
      type={type}
      className={`inline-flex items-center justify-center rounded-lg border px-3 py-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-accent disabled:cursor-not-allowed disabled:opacity-50 ${palette} ${className}`}
      {...props}
    />
  )
}
