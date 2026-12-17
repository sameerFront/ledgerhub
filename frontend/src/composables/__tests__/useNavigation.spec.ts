import { describe, expect, it } from 'vitest'

import { makeTenant, makeUser, ownerUser } from '@/__tests__/fixtures/user'
import { useAuthStore } from '@/stores/auth'
import { Permission, TenantRole } from '@/types/permissions'

import { useNavigation } from '../useNavigation'

const keysFor = (user: ReturnType<typeof makeUser> | null) => {
  useAuthStore().setUser(user)
  return useNavigation().value.map((item) => item.key)
}

describe('useNavigation', () => {
  it('shows a viewer only the dashboard and profile', () => {
    expect(keysFor(makeUser())).toEqual(['dashboard', 'profile'])
  })

  it('shows accountants the activity log', () => {
    const accountant = makeUser({
      current_tenant: makeTenant({ role: TenantRole.Accountant }),
      permissions: [Permission.DashboardView, Permission.ActivityView],
    })
    expect(keysFor(accountant)).toEqual(['dashboard', 'activity', 'profile'])
  })

  it('shows owners everything', () => {
    expect(keysFor(ownerUser())).toEqual(['dashboard', 'activity', 'company', 'profile'])
  })

  it('updates when the user changes', () => {
    const auth = useAuthStore()
    auth.setUser(ownerUser())
    const items = useNavigation()
    expect(items.value).toHaveLength(4)

    auth.setUser(null)
    expect(items.value.map((item) => item.key)).toEqual(['profile'])
  })
})
