import { flushPromises, mount } from '@vue/test-utils'
import type { InternalAxiosRequestConfig } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

import {
  fakeAdapter,
  type FakeReply,
  isCsrfCall,
  restoreAdapter,
} from '@/__tests__/helpers/fakeAdapter'
import { makeTenant, makeUser, ownerUser } from '@/__tests__/fixtures/user'
import { resetCsrfCookie } from '@/api'
import CompanySwitcher from '@/components/company/CompanySwitcher.vue'
import { useAuthStore } from '@/stores/auth'
import { Permission, TenantRole } from '@/types/permissions'
import type { User } from '@/types/user'

import AuthenticatedLayout from '../AuthenticatedLayout.vue'
import DashboardLayout from '../DashboardLayout.vue'

const toast = vi.hoisted(() => ({
  success: vi.fn<(message: string) => void>(),
  error: vi.fn<(message: string) => void>(),
}))
vi.mock('vue-sonner', () => ({ toast }))

const baghdad = makeTenant({ role: TenantRole.Owner })
const acme = makeTenant({ id: 2, name: 'Acme Studio', role: TenantRole.Viewer })

/** Two companies; switching to the second makes the user a Viewer. */
function api(overrides: Record<string, FakeReply> = {}) {
  return (config: InternalAxiosRequestConfig): FakeReply => {
    const reply = overrides[config.url ?? '']
    if (reply) return reply
    if (config.url === '/tenants') return { status: 200, data: { data: [acme, baghdad] } }
    if (config.url === '/tenants/2/switch') {
      return { status: 200, data: { data: makeUser({ id: 2, current_tenant: acme }) } }
    }
    return { status: 204 }
  }
}

const Page = { template: '<p data-test="page">page</p>' }

const listMounted = vi.fn<() => void>()
const ListPage = { template: '<p>list</p>', mounted: listMounted }

async function mountLayout(path = '/') {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      {
        path: '/',
        component: AuthenticatedLayout,
        children: [
          { path: '', component: Page, meta: { titleKey: 'nav.dashboard' } },
          { path: 'list', component: ListPage },
          { path: 'records/:id', component: Page },
          { path: 'company', component: Page, meta: { permission: Permission.TenantUpdate } },
        ],
      },
      { path: '/login', component: { template: '<p>login</p>' } },
    ],
  })
  await router.push(path)
  await router.isReady()

  const wrapper = mount(
    { template: '<RouterView />' },
    { global: { plugins: [router] }, attachTo: document.body },
  )
  await flushPromises()
  return { wrapper, router }
}

beforeEach(() => {
  fakeAdapter(api())
})

afterEach(() => {
  toast.success.mockReset()
  toast.error.mockReset()
  listMounted.mockReset()
  restoreAdapter()
  resetCsrfCookie()
  document.body.innerHTML = ''
})

describe('AuthenticatedLayout', () => {
  it('renders the child page with its title', async () => {
    useAuthStore().setUser(makeUser())
    const { wrapper } = await mountLayout()

    expect(wrapper.find('[data-test="page"]').exists()).toBe(true)
    expect(wrapper.get('[data-test="page-title"]').text()).toBe('Dashboard')
  })

  it('hides items the user has no permission for', async () => {
    useAuthStore().setUser(makeUser())
    const { wrapper } = await mountLayout()

    expect(wrapper.find('[data-test="nav-dashboard"]').exists()).toBe(true)
    expect(wrapper.find('[data-test="nav-profile"]').exists()).toBe(true)
    expect(wrapper.find('[data-test="nav-activity"]').exists()).toBe(false)
  })

  it('shows every item to admins', async () => {
    useAuthStore().setUser(ownerUser())
    const { wrapper } = await mountLayout()

    for (const key of ['dashboard', 'activity', 'profile']) {
      expect(wrapper.find(`[data-test="nav-${key}"]`).exists()).toBe(true)
    }
  })

  it('passes the signed-in user to the layout', async () => {
    useAuthStore().setUser(makeUser({ name: 'Sara Ahmed', avatar_url: 'http://x.test/a.png' }))
    const { wrapper } = await mountLayout()

    expect(wrapper.findComponent(DashboardLayout).props('user')).toEqual({
      name: 'Sara Ahmed',
      email: 'sara@example.com',
      avatarUrl: 'http://x.test/a.png',
    })
  })

  it('logs out, clears the store and goes to the login page', async () => {
    const calls = fakeAdapter(api())
    const auth = useAuthStore()
    auth.setUser(makeUser())
    const { wrapper, router } = await mountLayout()

    wrapper.findComponent(DashboardLayout).vm.$emit('logout')
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/login'))

    expect(auth.user).toBeNull()
    expect(calls.some((c) => c.url === '/logout')).toBe(true)
    expect(calls.some(isCsrfCall)).toBe(true)
  })

  it('still leaves when the logout request fails', async () => {
    fakeAdapter((config) => (isCsrfCall(config) ? { status: 204 } : 'network'))
    const auth = useAuthStore()
    auth.setUser(makeUser())
    const { wrapper, router } = await mountLayout()

    wrapper.findComponent(DashboardLayout).vm.$emit('logout')
    await vi.waitFor(() => expect(router.currentRoute.value.path).toBe('/login'))
    expect(auth.user).toBeNull()
  })
})

describe('AuthenticatedLayout – companies', () => {
  async function switchFrom(path: string, user: User = ownerUser()) {
    useAuthStore().setUser(user)
    const mounted = await mountLayout(path)
    mounted.wrapper.getComponent(CompanySwitcher).vm.$emit('switch', acme.id)
    await flushPromises()
    return mounted
  }

  it('lists the companies in the header', async () => {
    useAuthStore().setUser(ownerUser())
    const { wrapper } = await mountLayout()

    expect(wrapper.get('[data-test="company-switcher"]').text()).toContain('Baghdad Trading Co.')
  })

  it('works without the list when it fails to load', async () => {
    fakeAdapter(api({ '/tenants': { status: 500, data: {} } }))
    useAuthStore().setUser(ownerUser())
    const { wrapper } = await mountLayout()

    expect(wrapper.find('[data-test="page"]').exists()).toBe(true)
    expect(wrapper.find('[data-test="company-switcher"]').exists()).toBe(false)
  })

  it('remounts the page without its old filters after switching', async () => {
    const { router } = await switchFrom('/list?page=5')

    expect(useAuthStore().user?.current_tenant?.name).toBe('Acme Studio')
    expect(router.currentRoute.value.fullPath).toBe('/list')
    expect(listMounted).toHaveBeenCalledTimes(2)
    expect(toast.success).toHaveBeenCalledWith('You are now working in Acme Studio.')
  })

  it.each([
    ['a page the new role may not see', '/company'],
    ['a record of the old company', '/records/7'],
  ])('goes home from %s', async (_, path) => {
    const { router } = await switchFrom(path)

    expect(router.currentRoute.value.fullPath).toBe('/')
  })

  it('stays in the same company when switching fails', async () => {
    fakeAdapter(api({ '/tenants/2/switch': { status: 500, data: {} } }))
    const { router } = await switchFrom('/list?page=5')

    expect(useAuthStore().user?.current_tenant?.id).toBe(baghdad.id)
    expect(router.currentRoute.value.fullPath).toBe('/list?page=5')
    expect(toast.error).toHaveBeenCalledWith("Couldn't switch company. Please try again.")
  })
})
