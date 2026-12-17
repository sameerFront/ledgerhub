import { describe, expect, it } from 'vitest'

import { formatBasisPoints, parseBasisPoints } from '../basisPoints'

describe('basis points', () => {
  it.each([
    ['0', 0],
    ['8.25', 825],
    ['8.5', 850],
    ['0.07', 7],
    ['1.15', 115], // 1.15 * 100 is 114.99999999999999 as a float
    [' 15 ', 1500],
    ['١٥٫٥', 1550],
    ['100', 10000],
  ])('parses %j', (text, expected) => {
    expect(parseBasisPoints(text)).toBe(expected)
  })

  it.each(['', 'abc', '-1', '100.01', '1000', '1.234', '1,5', '.5', '5.'])('rejects %j', (text) => {
    expect(parseBasisPoints(text)).toBeNull()
  })

  it('formats and parses every rate back to itself', () => {
    expect([0, 7, 825, 850, 1500].map(formatBasisPoints)).toEqual([
      '0',
      '0.07',
      '8.25',
      '8.5',
      '15',
    ])
    for (let value = 0; value <= 10_000; value += 1) {
      expect(parseBasisPoints(formatBasisPoints(value))).toBe(value)
    }
  })
})
