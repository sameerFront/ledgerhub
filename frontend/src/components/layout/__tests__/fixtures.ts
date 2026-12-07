import { ActivityIcon, LayoutDashboardIcon, UserIcon } from '@lucide/vue'
import { defineComponent, h } from 'vue'
import { createMemoryHistory, createRouter, type Router } from 'vue-router'

import type { LayoutUser, NavItem } from '@/types/navigation'

export const navItems: NavItem[] = [
  { key: 'dashboard', labelKey: 'nav.dashboard', to: '/', icon: LayoutDashboardIcon },
  {
    key: 'activity',
    labelKey: 'nav.activity',
    to: '/activity',
    icon: ActivityIcon,
    permission: 'activity.view',
  },
  { key: 'profile', labelKey: 'nav.profile', to: '/profile', icon: UserIcon },
]

export const user: LayoutUser = { name: 'Jane Doe', email: 'jane@example.com' }

const Stub = defineComponent({ render: () => h('div') })

/** Memory router with stub pages for every nav target, already navigated to `path`. */
export async function makeRouter(path = '/'): Promise<Router> {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: ['/', '/activity', '/profile'].map((p) => ({ path: p, component: Stub })),
  })
  await router.push(path)
  await router.isReady()
  return router
}
