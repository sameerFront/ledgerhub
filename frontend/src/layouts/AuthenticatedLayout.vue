<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterView, useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'

import CompanySwitcher from '@/components/company/CompanySwitcher.vue'
import { useNavigation } from '@/composables/useNavigation'
import { GUARD_PATHS } from '@/router/guards'
import { useAuthStore } from '@/stores/auth'
import { useTenantStore } from '@/stores/tenant'
import type { LayoutUser } from '@/types/navigation'

import DashboardLayout from './DashboardLayout.vue'

/**
 * Route-level layout for the signed-in area: connects DashboardLayout to the
 * auth store (user, permission-filtered navigation, logout), the company switcher and
 * the route title.
 */
const auth = useAuthStore()
const tenant = useTenantStore()
const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const items = useNavigation()

const user = computed<LayoutUser | null>(() =>
  auth.user
    ? { name: auth.user.name, email: auth.user.email, avatarUrl: auth.user.avatar_url ?? null }
    : null,
)

const title = computed(() => (route.meta.titleKey ? t(route.meta.titleKey) : ''))

onMounted(async () => {
  try {
    await tenant.load()
  } catch {
    // Only the switcher depends on the list; the current company still works.
  }
})

/**
 * The page is keyed by company, so it remounts and loads the new company's data.
 * Filters, page numbers and record ids in the URL belong to the old one.
 */
async function switchCompany(id: number): Promise<void> {
  try {
    await tenant.switchTo(id)
  } catch {
    toast.error(t('company.switcher.failed'))
    return
  }

  const { permission } = route.meta
  const allowed = !permission || auth.can(permission)
  const hasParams = Object.keys(route.params).length > 0

  await router.replace(allowed && !hasParams ? { path: route.path } : GUARD_PATHS.home)
  toast.success(t('company.switcher.switched', { company: tenant.current?.name ?? '' }))
}

async function logout(): Promise<void> {
  try {
    await auth.logout()
  } catch {
    // The store forgets the session locally even when the request fails
    // (e.g. offline or already expired), so leaving is still correct.
  }
  await router.replace(GUARD_PATHS.login)
}
</script>

<template>
  <DashboardLayout :items="items" :user="user" @logout="logout">
    <template #title>
      <h1 class="truncate text-base font-semibold" data-test="page-title">{{ title }}</h1>
    </template>
    <template #actions>
      <CompanySwitcher
        :tenants="tenant.tenants"
        :current="tenant.current"
        :switching="tenant.switching"
        @switch="switchCompany"
      />
    </template>
    <RouterView :key="tenant.current?.id" />
  </DashboardLayout>
</template>
