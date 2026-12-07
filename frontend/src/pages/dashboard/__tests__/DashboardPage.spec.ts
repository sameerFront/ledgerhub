import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import { makeUser } from '@/__tests__/fixtures/user'
import ComingSoonPage from '@/pages/common/ComingSoonPage.vue'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'

import DashboardPage from '../DashboardPage.vue'

beforeEach(() => {
  vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('offline')))
})

describe('DashboardPage', () => {
  it('greets the user and shows the placeholder and health card', async () => {
    useAuthStore().setUser(makeUser({ name: 'Sara' }))

    const wrapper = mount(DashboardPage)
    await flushPromises()

    expect(wrapper.get('[data-test="welcome"]').text()).toBe('Welcome back, Sara')
    expect(wrapper.find('[data-test="coming-soon"]').exists()).toBe(true)
    expect(wrapper.find('[data-test="health-error"]').exists()).toBe(true)
  })

  it('greets in Arabic', async () => {
    useAuthStore().setUser(makeUser({ name: 'سارة' }))
    await useLocaleStore().setLocale('ar')

    const wrapper = mount(DashboardPage)

    expect(wrapper.get('[data-test="welcome"]').text()).toBe('مرحبًا بعودتك يا سارة')
  })
})

describe('ComingSoonPage', () => {
  it('explains the section is not built yet', () => {
    expect(mount(ComingSoonPage).text()).toContain('Coming soon')
  })
})
