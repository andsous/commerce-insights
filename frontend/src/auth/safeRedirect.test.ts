import { describe, expect, it } from 'vitest'
import { loginRedirect, safeInternalPath } from './safeRedirect'

describe('safeInternalPath', () => {
  it('allows internal commercial routes and query strings', () => {
    expect(safeInternalPath('/compras?customerName=Ana')).toBe('/compras?customerName=Ana')
    expect(safeInternalPath('/compras/16')).toBe('/compras/16')
    expect(safeInternalPath('/')).toBe('/')
  })

  it('rejects open redirects', () => {
    expect(safeInternalPath('https://evil.example/phishing')).toBe('/')
    expect(safeInternalPath('//evil.example')).toBe('/')
    expect(safeInternalPath('/\\evil.example')).toBe('/')
    expect(safeInternalPath('/login')).toBe('/')
    expect(safeInternalPath('/settings')).toBe('/')
    expect(safeInternalPath('compras')).toBe('/')
  })
})

describe('loginRedirect', () => {
  it('preserves the originally requested path', () => {
    expect(loginRedirect('/compras', '?page=2')).toBe('/login?from=%2Fcompras%3Fpage%3D2')
  })
})
