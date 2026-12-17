import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import type { InternalAxiosRequestConfig } from 'axios'
import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter, RouterView } from 'vue-router'

import { paginated } from '@/__tests__/fixtures/paginated'
import { ownerUser } from '@/__tests__/fixtures/user'
import { axe } from '@/__tests__/helpers/axe'
import {
  fakeAdapter,
  type FakeReply,
  isCsrfCall,
  restoreAdapter,
} from '@/__tests__/helpers/fakeAdapter'
import { resetCsrfCookie } from '@/api'
import { appRoutes } from '@/router/modules/app'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import type { Activity } from '@/types/activity'

/**
 * The signed-in pages, rendered in the real app shell (AuthenticatedLayout) so
 * landmarks, heading order and duplicate ids are checked as users get them.
 */

vi.mock('vue-sonner', () => ({
  toast: {
    success: vi.fn<(message: string) => void>(),
    info: vi.fn<(message: string) => void>(),
    error: vi.fn<(message: string) => void>(),
  },
}))

const activities: Activity[] = [
  {
    id: 1,
    log_name: 'users',
    event: 'updated',
    description: 'updated',
    subject_type: 'User',
    subject_id: 3,
    causer: { id: 2, name: 'Admin User' },
    properties: { ip: '127.0.0.1' },
    changes: { attributes: { name: 'New' }, old: { name: 'Old' } },
    created_at: '2026-12-07T10:00:00Z',
  },
  {
    id: 2,
    log_name: 'auth',
    event: 'login_failed',
    description: 'login_failed',
    subject_type: null,
    subject_id: null,
    causer: null,
    properties: { email: 'ghost@example.com' },
    changes: {},
    created_at: '2026-12-07T09:00:00Z',
  },
]

function api(config: InternalAxiosRequestConfig): FakeReply {
  if (isCsrfCall(config)) return { status: 204 }
  if (config.url === '/activity') return { status: 200, data: paginated(activities, { total: 40 }) }
  if (config.url === '/tenants') return { status: 200, data: { data: [] } }
  return { status: 404, data: {} }
}

let wrapper: VueWrapper | undefined

async function open(path: string) {
  useAuthStore().setUser(ownerUser())
  fakeAdapter(api)
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [...appRoutes, { path: '/login', component: { render: () => null } }],
  })
  await router.push(path)
  await router.isReady()
  wrapper = mount(RouterView, { global: { plugins: [router] }, attachTo: document.body })
  await flushPromises()
  return wrapper
}

beforeAll(async () => {
  await Promise.all(
    [
      () => import('@/layouts/AuthenticatedLayout.vue'),
      () => import('@/pages/dashboard/DashboardPage.vue'),
      () => import('@/pages/activity/ActivityPage.vue'),
      () => import('@/pages/company/CompanySettingsPage.vue'),
      () => import('@/pages/profile/ProfilePage.vue'),
    ].map((load) => load()),
  )
}, 30_000)

beforeEach(() => {
  // BackendHealthCard polls /up with fetch.
  vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')))
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = undefined
  restoreAdapter()
  resetCsrfCookie()
  vi.unstubAllGlobals()
  document.body.innerHTML = ''
})

describe('signed-in pages accessibility', () => {
  it('dashboard has no violations', async () => {
    await open('/')
    expect(document.querySelector('[data-test="welcome"]')).not.toBeNull()
    expect(await axe(document.body)).toHaveNoViolations()
  })

  it('activity has no violations with the changes expanded', async () => {
    const page = await open('/activity')
    await page.get('[data-test="toggle-changes"]').trigger('click')
    await flushPromises()
    expect(page.find('[data-test="changes"]').exists()).toBe(true)
    expect(await axe(document.body)).toHaveNoViolations()
  })

  it('company settings have no violations', async () => {
    await open('/company')
    expect(document.querySelector('[data-test="company-page"]')).not.toBeNull()
    expect(await axe(document.body)).toHaveNoViolations()
  })

  it('profile has no violations', async () => {
    await open('/profile')
    expect(document.querySelector('[data-test="profile-page"]')).not.toBeNull()
    expect(await axe(document.body)).toHaveNoViolations()
  })

  it('activity has no violations in Arabic (RTL)', async () => {
    await useLocaleStore().setLocale('ar')
    await open('/activity')
    expect(await axe(document.body)).toHaveNoViolations()
  })
})
