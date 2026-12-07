/**
 * ApexCharts helpers shared by dashboard charts. Pure apart from reading the
 * theme's CSS variables, so they can be unit tested (jsdom gets the fallbacks).
 *
 * RTL: ApexCharts has no option to run a category x-axis right → left
 * (`yaxis.reversed` flips values vertically; there is no `xaxis.reversed`).
 * So in RTL we reverse the categories *and* the series data together
 * (`orderForDirection`) and move the y-axis to the right with `yaxis.opposite`.
 * Time then flows right → left, as Arabic readers expect.
 */
import type { ApexOptions } from 'apexcharts'

export type Direction = 'ltr' | 'rtl'
export type ChartTheme = 'light' | 'dark'

export interface ChartPalette {
  series: [string, string, string, string, string]
  foreground: string
  muted: string
  border: string
  surface: string
  fontFamily: string
}

/** Used where CSS isn't loaded (unit tests) or a variable is missing. */
const FALLBACK: Record<ChartTheme, ChartPalette> = {
  light: {
    series: ['#2563eb', '#0d9488', '#f59e0b', '#db2777', '#7c3aed'],
    foreground: '#0a0a0a',
    muted: '#737373',
    border: '#e5e5e5',
    surface: '#ffffff',
    fontFamily: 'inherit',
  },
  dark: {
    series: ['#60a5fa', '#2dd4bf', '#fbbf24', '#f472b6', '#a78bfa'],
    foreground: '#fafafa',
    muted: '#a1a1a1',
    border: 'rgba(255, 255, 255, 0.1)',
    surface: '#171717',
    fontFamily: 'inherit',
  },
}

/** Reads the chart palette from the CSS variables of the current theme. */
export function readChartPalette(theme: ChartTheme): ChartPalette {
  const fallback = FALLBACK[theme]
  if (typeof document === 'undefined') return fallback

  const rootStyle = getComputedStyle(document.documentElement)
  const read = (name: string, otherwise: string) =>
    rootStyle.getPropertyValue(name).trim() || otherwise

  return {
    series: fallback.series.map((color, index) =>
      read(`--chart-${index + 1}`, color),
    ) as ChartPalette['series'],
    foreground: read('--foreground', fallback.foreground),
    muted: read('--muted-foreground', fallback.muted),
    border: read('--border', fallback.border),
    surface: read('--card', fallback.surface),
    // The body font follows the locale (IBM Plex Sans Arabic for `ar`).
    fontFamily: getComputedStyle(document.body).fontFamily.trim() || fallback.fontFamily,
  }
}

/** Puts time-ordered data in reading order: oldest at the start edge of the axis. */
export function orderForDirection<T>(items: readonly T[], dir: Direction): T[] {
  return dir === 'rtl' ? [...items].reverse() : [...items]
}

export interface ChartBaseInput {
  dir: Direction
  theme: ChartTheme
  formatNumber: (value: number) => string
  reducedMotion?: boolean
  palette?: ChartPalette
}

/** Options every chart shares: theme, font, no toolbar, reduced motion. */
export function baseChartOptions(
  input: ChartBaseInput,
  palette: ChartPalette = input.palette ?? readChartPalette(input.theme),
): ApexOptions {
  return {
    chart: {
      background: 'transparent',
      fontFamily: palette.fontFamily,
      foreColor: palette.muted,
      parentHeightOffset: 0,
      toolbar: { show: false },
      zoom: { enabled: false },
      animations: {
        enabled: !input.reducedMotion,
        speed: 400,
        animateGradually: { enabled: false },
        dynamicAnimation: { enabled: false },
      },
    },
    theme: { mode: input.theme },
    tooltip: { theme: input.theme, style: { fontFamily: palette.fontFamily } },
    states: { active: { filter: { type: 'none' } } },
  }
}
