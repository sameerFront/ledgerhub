import type { TenantRoleName } from './permissions'

/** A company the user belongs to, as returned by Laravel's `TenantResource`. */
export interface Tenant {
  id: number
  name: string
  slug: string
  /** ISO 4217 code, e.g. `USD`. */
  currency: string
  /** Default tax in basis points: 1500 = 15%. */
  tax_rate: number
  logo_url: string | null
  /** The user's role in this company. */
  role: TenantRoleName
}
