import { flushPromises, mount, type VueWrapper } from '@vue/test-utils'
import type { InternalAxiosRequestConfig } from 'axios'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import { makeTenant, makeUser } from '@/__tests__/fixtures/user'
import { axe } from '@/__tests__/helpers/axe'
import {
  fakeAdapter,
  type FakeReply,
  isCsrfCall,
  restoreAdapter,
} from '@/__tests__/helpers/fakeAdapter'
import { resetCsrfCookie } from '@/api'
import { Select } from '@/components/ui/select'
import { useAuthStore } from '@/stores/auth'
import { useLocaleStore } from '@/stores/locale'
import { TenantRole } from '@/types/permissions'
import type { Tenant } from '@/types/tenant'

import CompanySettingsPage from '../CompanySettingsPage.vue'

const toast = vi.hoisted(() => ({ success: vi.fn<(message: string) => void>() }))
vi.mock('vue-sonner', () => ({ toast }))

const tenant = makeTenant({ role: TenantRole.Owner, currency: 'USD', tax_rate: 825 })

let wrapper: VueWrapper | undefined

function mountPage(current: Tenant = tenant) {
  useAuthStore().setUser(makeUser({ current_tenant: current }))
  wrapper = mount(CompanySettingsPage, { attachTo: document.body })
  return wrapper
}

function api(handler: (config: InternalAxiosRequestConfig) => FakeReply) {
  const calls = fakeAdapter((config) => (isCsrfCall(config) ? { status: 204 } : handler(config)))
  return () => calls.filter((call) => !isCsrfCall(call))
}

async function submit(page: VueWrapper) {
  await page.get('[data-test="company-form"]').trigger('submit')
  await flushPromises()
}

const valueOf = (page: VueWrapper, id: string) => page.get<HTMLInputElement>(id).element.value

beforeEach(() => {
  // jsdom has no object URLs.
  Object.assign(URL, { createObjectURL: () => 'blob:preview', revokeObjectURL: () => undefined })
})

afterEach(() => {
  wrapper?.unmount()
  wrapper = undefined
  restoreAdapter()
  resetCsrfCookie()
  toast.success.mockReset()
  document.body.innerHTML = ''
})

describe('CompanySettingsPage', () => {
  it('prefills the settings, with the tax rate as a percentage', () => {
    const page = mountPage()

    expect(valueOf(page, '#company-name')).toBe('Baghdad Trading Co.')
    expect(valueOf(page, '#company-tax-rate')).toBe('8.25')
    expect(page.getComponent(Select).props('modelValue')).toBe('USD')
    expect(page.get('[data-test="company-submit"]').attributes('disabled')).toBeDefined()
  })

  it('saves basis points and updates the current company', async () => {
    const updated = { ...tenant, name: 'New name', currency: 'IQD', tax_rate: 1550 }
    const calls = api(() => ({ status: 200, data: { data: updated } }))
    const page = mountPage()

    await page.get('#company-name').setValue(' New name ')
    page.getComponent(Select).vm.$emit('update:modelValue', 'IQD')
    await page.get('#company-tax-rate').setValue('١٥٫٥')
    await submit(page)

    const [call] = calls()
    expect([call?.method, call?.url]).toEqual(['put', '/tenant'])
    expect(JSON.parse(String(call?.data))).toEqual({
      name: 'New name',
      currency: 'IQD',
      tax_rate: 1550,
    })
    expect(useAuthStore().user?.current_tenant).toEqual(updated)
    expect(valueOf(page, '#company-tax-rate')).toBe('15.5')
    expect(page.get('[data-test="company-submit"]').attributes('disabled')).toBeDefined()
    expect(toast.success).toHaveBeenCalledWith('The company details have been updated.')
  })

  it('rejects an invalid tax rate without calling the API', async () => {
    const calls = api(() => ({ status: 500, data: {} }))
    const page = mountPage()

    await page.get('#company-tax-rate').setValue('101')
    await submit(page)

    expect(page.get('#company-tax-rate-error').text()).toContain('from 0 to 100')
    expect(calls()).toHaveLength(0)

    await page.get('#company-tax-rate').setValue('10')
    expect(page.find('#company-tax-rate-error').exists()).toBe(false)
  })

  it('shows server validation errors under the field', async () => {
    api(() => ({
      status: 422,
      data: { message: 'Invalid', errors: { name: ['The name field is required.'] } },
    }))
    const page = mountPage()

    await page.get('#company-name').setValue('')
    await submit(page)

    expect(page.get('#company-name-error').text()).toBe('The name field is required.')
    expect(toast.success).not.toHaveBeenCalled()
  })

  it('uploads a logo and then removes it', async () => {
    const logoUrl = 'http://x.test/storage/logos/a.png'
    const calls = api((config) => ({
      status: 200,
      data: { data: { ...tenant, logo_url: config.method === 'post' ? logoUrl : null } },
    }))
    const page = mountPage()

    const input = page.get<HTMLInputElement>('[data-test="logo-input"]')
    const file = new File(['x'], 'logo.png', { type: 'image/png' })
    Object.defineProperty(input.element, 'files', { value: [file], configurable: true })
    await input.trigger('change')
    await page.get('[data-test="logo-upload"]').trigger('click')
    await flushPromises()

    const [upload] = calls()
    expect(upload?.url).toBe('/tenant/logo')
    const body: unknown = upload?.data
    expect(body instanceof FormData && body.get('logo')).toBeInstanceOf(File)
    expect(page.get('[data-test="logo-current"] img').attributes('src')).toBe(logoUrl)

    await page.get('[data-test="logo-remove"]').trigger('click')
    await flushPromises()
    document.querySelector<HTMLElement>('[data-test="logo-remove-confirm"]')?.click()
    await flushPromises()

    expect(calls().map((call) => call.method)).toEqual(['post', 'delete'])
    expect(useAuthStore().user?.current_tenant?.logo_url).toBeNull()
    expect(toast.success).toHaveBeenLastCalledWith('The logo has been removed.')
  })

  it.each(['en', 'ar'] as const)('has no accessibility violations (%s)', async (locale) => {
    await useLocaleStore().setLocale(locale)
    const page = mountPage()
    expect(await axe(page.element)).toHaveNoViolations()
  })
})
