import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'

import { tenantsApi } from '@/api'
import type { Tenant } from '@/types/tenant'

import { useAuthStore } from './auth'

/**
 * The user's companies. The current one lives on the auth user, because it
 * arrives together with the permissions it grants.
 */
export const useTenantStore = defineStore('tenant', () => {
  const auth = useAuthStore()

  const tenants = ref<Tenant[]>([])
  const switching = ref(false)

  const current = computed(() => auth.user?.current_tenant ?? null)

  // Never show one user's companies to the next one who signs in.
  watch(
    () => auth.user?.id,
    () => {
      tenants.value = []
    },
    { flush: 'sync' },
  )

  async function load(): Promise<void> {
    tenants.value = await tenantsApi.list()
  }

  async function switchTo(id: number): Promise<void> {
    if (switching.value || id === current.value?.id) return

    switching.value = true
    try {
      auth.setUser(await tenantsApi.switchTo(id))
    } finally {
      switching.value = false
    }
  }

  /** After the current company's settings changed. */
  function updateCurrent(tenant: Tenant): void {
    if (auth.user?.current_tenant?.id === tenant.id) {
      auth.setUser({ ...auth.user, current_tenant: tenant })
    }
    tenants.value = tenants.value.map((item) => (item.id === tenant.id ? tenant : item))
  }

  return { tenants, current, switching, load, switchTo, updateCurrent }
})
