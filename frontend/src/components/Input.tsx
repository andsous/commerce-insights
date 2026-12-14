import type { InputHTMLAttributes } from 'react'

type InputProps = InputHTMLAttributes<HTMLInputElement>

export function Input({ className = '', ...props }: InputProps) {
  return (
    <input
      className={`h-9 w-full rounded-lg border border-app-border bg-app-surface px-3 text-sm text-app-text placeholder:text-app-muted transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-app-primary disabled:cursor-not-allowed disabled:opacity-50 ${className}`}
      {...props}
    />
  )
}
