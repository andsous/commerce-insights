import { cleanup } from '@testing-library/react'
import '@testing-library/jest-dom/vitest'
import { afterEach } from 'vitest'

afterEach(() => {
  cleanup()
})

const chartBox = { width: 800, height: 280 }

class ResizeObserverStub implements ResizeObserver {
  private readonly callback: ResizeObserverCallback

  constructor(callback: ResizeObserverCallback) {
    this.callback = callback
  }

  observe(target: Element): void {
    this.callback(
      [
        {
          target,
          contentRect: DOMRectReadOnly.fromRect({
            x: 0,
            y: 0,
            width: chartBox.width,
            height: chartBox.height,
          }),
          borderBoxSize: [{ inlineSize: chartBox.width, blockSize: chartBox.height }],
          contentBoxSize: [{ inlineSize: chartBox.width, blockSize: chartBox.height }],
          devicePixelContentBoxSize: [{ inlineSize: chartBox.width, blockSize: chartBox.height }],
        } as ResizeObserverEntry,
      ],
      this,
    )
  }

  unobserve(): void {}

  disconnect(): void {}
}

globalThis.ResizeObserver = ResizeObserverStub

Object.defineProperty(HTMLElement.prototype, 'getBoundingClientRect', {
  configurable: true,
  value: () => ({
    x: 0,
    y: 0,
    width: chartBox.width,
    height: chartBox.height,
    top: 0,
    right: chartBox.width,
    bottom: chartBox.height,
    left: 0,
    toJSON: () => ({}),
  }),
})

Object.defineProperty(HTMLElement.prototype, 'clientWidth', {
  configurable: true,
  get: () => chartBox.width,
})

Object.defineProperty(HTMLElement.prototype, 'clientHeight', {
  configurable: true,
  get: () => chartBox.height,
})

Object.defineProperty(HTMLElement.prototype, 'offsetWidth', {
  configurable: true,
  get: () => chartBox.width,
})

Object.defineProperty(HTMLElement.prototype, 'offsetHeight', {
  configurable: true,
  get: () => chartBox.height,
})
