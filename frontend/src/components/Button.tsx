import type { ButtonHTMLAttributes } from 'react'

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: 'default' | 'primary'
}

export function Button({ className = '', type = 'button', variant = 'default', ...props }: ButtonProps) {
  const palette =
    variant === 'primary'
      ? 'border-app-primary bg-app-primary text-white hover:bg-app-primary-hover'
      : 'border-app-border bg-app-surface text-app-text hover:bg-app-bg'

  return (
    <button
      type={type}
      className={`inline-flex h-9 items-center justify-center rounded-lg border px-3 text-sm font-medium transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary disabled:cursor-not-allowed disabled:opacity-50 ${palette} ${className}`}
      {...props}
    />
  )
}
