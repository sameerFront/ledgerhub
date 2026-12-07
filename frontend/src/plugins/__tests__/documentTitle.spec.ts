import { describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'

import { useLocaleStore } from '@/stores/locale'

import { setupDocumentTitle } from '../documentTitle'

const Stub = { template: '<div />' }

describe('setupDocumentTitle', () => {
  it('uses the route title and the app name, in the active locale', async () => {
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/', component: Stub },
        { path: '/activity', component: Stub, meta: { titleKey: 'nav.activity' } },
      ],
    })
    setupDocumentTitle(router)

    await router.push('/')
    expect(document.title).toBe('LedgerHub')

    await router.push('/activity')
    expect(document.title).toBe('Activity · LedgerHub')

    await useLocaleStore().setLocale('ar')
    await nextTick()
    expect(document.title).toBe('النشاط · ليدجر هب')
  })
})
