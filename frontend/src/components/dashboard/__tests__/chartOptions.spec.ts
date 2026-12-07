import { describe, expect, it } from 'vitest'

import { baseChartOptions, orderForDirection, readChartPalette } from '../chartOptions'

const formatNumber = (value: number) => `n${value}`

describe('baseChartOptions', () => {
  it('hides the toolbar, follows the theme and honours reduced motion', () => {
    const dark = baseChartOptions({ dir: 'ltr', theme: 'dark', formatNumber, reducedMotion: true })
    const light = baseChartOptions({ dir: 'ltr', theme: 'light', formatNumber })

    expect(dark.chart?.toolbar?.show).toBe(false)
    expect(dark.chart?.animations?.enabled).toBe(false)
    expect(light.chart?.animations?.enabled).toBe(true)
    expect(dark.theme?.mode).toBe('dark')
    expect(dark.tooltip?.theme).toBe('dark')
    expect(light.theme?.mode).toBe('light')
  })
})

describe('readChartPalette', () => {
  it('falls back to the built-in palette when CSS is not loaded', () => {
    const palette = readChartPalette('light')

    expect(palette.series[0]).toBe('#2563eb')
    expect(readChartPalette('dark').series[0]).toBe('#60a5fa')
  })

  it('prefers the CSS variables when present', () => {
    document.documentElement.style.setProperty('--chart-1', '#123456')

    expect(readChartPalette('light').series[0]).toBe('#123456')
  })
})

describe('orderForDirection', () => {
  it('reverses only for RTL and returns a copy', () => {
    const items = [1, 2, 3]

    expect(orderForDirection(items, 'rtl')).toEqual([3, 2, 1])
    expect(orderForDirection(items, 'ltr')).not.toBe(items)
    expect(items).toEqual([1, 2, 3])
  })
})
