import { ApiError } from './client'

export function queryErrorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    return error.message
  }

  return 'Falha de comunicação com o backend.'
}
