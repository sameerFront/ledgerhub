import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'

import { makeTenant } from '@/__tests__/fixtures/user'
import { axe } from '@/__tests__/helpers/axe'
import { useLocaleStore } from '@/stores/locale'
import { TenantRole } from '@/types/permissions'

import CompanySwitcher from '../CompanySwitcher.vue'

const baghdad = makeTenant({ role: TenantRole.Owner })
const acme = makeTenant({ id: 2, name: 'Acme Studio', role: TenantRole.Viewer })

const mountSwitcher = (props: Partial<InstanceType<typeof CompanySwitcher>['$props']> = {}) =>
  mount(CompanySwitcher, {
    props: { tenants: [acme, baghdad], current: baghdad, switching: false, ...props },
    attachTo: document.body,
  })

async function openMenu(wrapper: ReturnType<typeof mountSwitcher>) {
  await wrapper.get('[data-test="company-switcher"]').trigger('keydown', { key: 'Enter' })
  await flushPromises()
}

const item = (id: number) => document.querySelector<HTMLElement>(`[data-test="company-${id}"]`)

afterEach(() => {
  document.body.innerHTML = ''
})

describe('CompanySwitcher', () => {
  it('is hidden with one company', () => {
    expect(
      mountSwitcher({ tenants: [baghdad] })
        .find('[data-test="company-switcher"]')
        .exists(),
    ).toBe(false)
  })

  it('names the current company on the button', () => {
    const wrapper = mountSwitcher()
    expect(wrapper.get('[data-test="company-switcher"]').text()).toContain(
      'Switch company: Baghdad Trading Co.',
    )
    wrapper.unmount()
  })

  it('shows the role in each company and marks the current one', async () => {
    const wrapper = mountSwitcher()
    await openMenu(wrapper)

    expect(item(1)?.textContent).toContain('Owner')
    expect(item(1)?.getAttribute('aria-checked')).toBe('true')
    expect(item(2)?.textContent).toContain('Viewer')
    expect(item(2)?.getAttribute('aria-checked')).toBe('false')
    wrapper.unmount()
  })

  it('emits the chosen company, but not the current one', async () => {
    const wrapper = mountSwitcher()
    await openMenu(wrapper)
    item(1)?.click()
    await flushPromises()
    expect(wrapper.emitted('switch')).toBeUndefined()

    await openMenu(wrapper)
    item(2)?.click()
    await flushPromises()
    expect(wrapper.emitted('switch')).toEqual([[2]])
    wrapper.unmount()
  })

  it('is disabled while switching', () => {
    const wrapper = mountSwitcher({ switching: true })
    expect(wrapper.get('[data-test="company-switcher"]').attributes('disabled')).toBeDefined()
    wrapper.unmount()
  })

  it.each(['en', 'ar'] as const)('has no accessibility violations (%s)', async (locale) => {
    await useLocaleStore().setLocale(locale)
    const wrapper = mountSwitcher()
    expect(await axe(wrapper.element)).toHaveNoViolations()
    wrapper.unmount()
  })
})
