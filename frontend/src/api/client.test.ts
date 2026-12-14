import { afterEach, describe, expect, it, vi } from 'vitest'
import { fetchPurchase, fetchPurchases } from './client'

describe('apiGet', () => {
  afterEach(() => {
    vi.unstubAllGlobals()
  })

  it('throws ApiError with the backend message', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () =>
        new Response(JSON.stringify({ message: 'Compra não encontrada.' }), {
          status: 404,
          headers: { 'Content-Type': 'application/json' },
        }),
      ),
    )

    await expect(fetchPurchase('9')).rejects.toMatchObject({
      status: 404,
      message: 'Compra não encontrada.',
    })
    expect(fetch).toHaveBeenCalledWith(
      '/api/v1/purchases/9',
      expect.objectContaining({ credentials: 'same-origin', method: 'GET' }),
    )
  })

  it('maps network failures to a communication error', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(async () => {
        throw new TypeError('Failed to fetch')
      }),
    )

    await expect(fetchPurchases()).rejects.toMatchObject({
      status: 0,
      message: 'Falha de comunicação com o backend.',
    })
  })
})
