import { describe, expect, it } from 'vitest'
import { ApiError } from './client'
import { queryErrorMessage } from './queryError'

describe('queryErrorMessage', () => {
  it('uses the API message and falls back on transport failures', () => {
    expect(queryErrorMessage(new ApiError(500, 'Falha ao consultar o backend.'))).toBe('Falha ao consultar o backend.')
    expect(queryErrorMessage(new Error('network'))).toBe('Falha de comunicação com o backend.')
  })
})
