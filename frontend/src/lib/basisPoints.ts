/**
 * Tax rates are integers in basis points (825 = 8.25%). These helpers convert
 * from and to the text a person types, without going through a float.
 */
export const MAX_BASIS_POINTS = 10_000

const ARABIC_ZERO = 0x0660

/** "8.25" → 825. Accepts Arabic digits and separator; null when it isn't 0–100 with up to 2 decimals. */
export function parseBasisPoints(text: string): number | null {
  const normalized = text
    .trim()
    .replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - ARABIC_ZERO))
    .replace('٫', '.')

  const match = /^(\d{1,3})(?:\.(\d{1,2}))?$/.exec(normalized)
  if (!match) return null

  const value = Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0'))
  return value <= MAX_BASIS_POINTS ? value : null
}

/** 825 → "8.25", 1500 → "15". */
export function formatBasisPoints(value: number): string {
  const whole = Math.trunc(value / 100)
  const fraction = String(value % 100)
    .padStart(2, '0')
    .replace(/0+$/, '')
  return fraction ? `${whole}.${fraction}` : String(whole)
}
