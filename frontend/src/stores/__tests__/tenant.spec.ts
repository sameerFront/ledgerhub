import { afterEach, describe, expect, it } from 'vitest'

import { makeTenant, makeUser } from '@/__tests__/fixtures/user'
import { fakeAdapter, isCsrfCall, restoreAdapter } from '@/__tests__/helpers/fakeAdapter'
import { resetCsrfCookie } from '@/api'

import { useAuthStore } from '../auth'
import { useTenantStore } from '../tenant'

const first = makeTenant()
const second = makeTenant({ id: 2, name: 'Acme Studio' })

function api() {
  return fakeAdapter((config) => {
    if (isCsrfCall(config)) return { status: 204 }
    if (config.url === '/tenants') return { status: 200, data: { data: [first, second] } }
    return { status: 200, data: { data: makeUser({ current_tenant: second, permissions: [] }) } }
  })
}

afterEach(() => {
  restoreAdapter()
  resetCsrfCookie()
})

describe('tenant store', () => {
  it('switches company together with the permissions', async () => {
    api()
    const auth = useAuthStore()
    const store = useTenantStore()
    auth.setUser(makeUser())

    await store.switchTo(second.id)

    expect(store.current).toEqual(second)
    expect(auth.can('dashboard.view')).toBe(false)
    expect(store.switching).toBe(false)
  })

  it('ignores the current company and a second click while switching', async () => {
    const calls = api()
    useAuthStore().setUser(makeUser())
    const store = useTenantStore()

    await store.switchTo(first.id)
    expect(calls).toHaveLength(0)

    await Promise.all([store.switchTo(second.id), store.switchTo(second.id)])
    expect(calls.filter((call) => call.url === '/tenants/2/switch')).toHaveLength(1)
  })

  it('updates the company in the list and on the user', async () => {
    api()
    const auth = useAuthStore()
    const store = useTenantStore()
    auth.setUser(makeUser())
    await store.load()

    store.updateCurrent({ ...first, name: 'Renamed' })

    expect(store.tenants.map((item) => item.name)).toEqual(['Renamed', 'Acme Studio'])
    expect(auth.user?.current_tenant?.name).toBe('Renamed')
  })

  it("forgets one user's companies when another signs in", async () => {
    api()
    const auth = useAuthStore()
    const store = useTenantStore()
    auth.setUser(makeUser())
    await store.load()

    auth.setUser(makeUser({ id: 9 }))

    expect(store.tenants).toEqual([])
  })
})
