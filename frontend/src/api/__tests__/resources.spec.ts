import { afterEach, beforeEach, describe, expect, it } from 'vitest'

import { activityApi, http, profileApi, resetCsrfCookie } from '..'
import { paginated } from '@/__tests__/fixtures/paginated'
import { makeUser } from '@/__tests__/fixtures/user'
import { fakeAdapter, isCsrfCall, restoreAdapter } from '@/__tests__/helpers/fakeAdapter'

beforeEach(() => {
  resetCsrfCookie()
})

afterEach(() => {
  restoreAdapter()
})

/** Full URL the request would hit, query string included. */
const urlOf = (config: Parameters<typeof http.getUri>[0]) => decodeURIComponent(http.getUri(config))

describe('activityApi', () => {
  it('lists activity with an event filter', async () => {
    const calls = fakeAdapter(() => ({ status: 200, data: paginated([]) }))

    await activityApi.list({ page: 3, filter: { event: 'login' } })

    expect(urlOf(calls[0]!)).toBe('/api/activity?page=3&filter[event]=login')
  })
})

describe('profileApi', () => {
  it('updates the profile and password', async () => {
    const user = makeUser()
    const calls = fakeAdapter((config) =>
      isCsrfCall(config) || config.url === '/profile/password'
        ? { status: 204 }
        : { status: 200, data: { data: user } },
    )

    await expect(profileApi.update({ name: 'Sara', email: 'sara@example.com' })).resolves.toEqual(
      user,
    )
    await expect(
      profileApi.updatePassword({
        current_password: 'old-password',
        password: 'new-password',
        password_confirmation: 'new-password',
      }),
    ).resolves.toBeUndefined()

    const api = calls.filter((call) => !isCsrfCall(call)).map((c) => `${c.method} ${c.url}`)
    expect(api).toEqual(['put /profile', 'put /profile/password'])
  })

  it('uploads the avatar as multipart form data and removes it', async () => {
    const user = makeUser({ avatar_url: '/storage/avatars/1.png' })
    const calls = fakeAdapter((config) =>
      isCsrfCall(config) ? { status: 204 } : { status: 200, data: { data: user } },
    )
    const file = new File(['png'], 'me.png', { type: 'image/png' })

    await expect(profileApi.uploadAvatar(file)).resolves.toEqual(user)
    await expect(profileApi.removeAvatar()).resolves.toEqual(user)

    const [upload, remove] = calls.filter((call) => !isCsrfCall(call))
    expect(upload?.method).toBe('post')
    expect(upload?.url).toBe('/profile/avatar')
    expect(upload?.data).toBeInstanceOf(FormData)
    expect((upload!.data as FormData).get('avatar')).toBe(file)
    expect(remove?.method).toBe('delete')
  })
})
