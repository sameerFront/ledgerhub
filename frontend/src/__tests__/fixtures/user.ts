import { Permission, TenantRole } from '@/types/permissions'
import type { Tenant } from '@/types/tenant'
import type { User } from '@/types/user'

export function makeTenant(overrides: Partial<Tenant> = {}): Tenant {
  return {
    id: 1,
    name: 'Baghdad Trading Co.',
    slug: 'baghdad-trading-co',
    currency: 'IQD',
    tax_rate: 0,
    logo_url: null,
    role: TenantRole.Viewer,
    ...overrides,
  }
}

/** A Viewer of one company. */
export function makeUser(overrides: Partial<User> = {}): User {
  return {
    id: 1,
    name: 'Sara Ahmed',
    email: 'sara@example.com',
    email_verified_at: '2026-01-01T00:00:00+00:00',
    avatar_url: null,
    created_at: '2026-01-01T00:00:00+00:00',
    current_tenant: makeTenant(),
    permissions: [Permission.DashboardView],
    ...overrides,
  }
}

export const ownerUser = (): User =>
  makeUser({
    id: 2,
    name: 'Omar Hassan',
    current_tenant: makeTenant({ role: TenantRole.Owner }),
    permissions: Object.values(Permission),
  })
