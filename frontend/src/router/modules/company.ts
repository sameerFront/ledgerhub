import type { RouteRecordRaw } from 'vue-router'

import { Permission } from '@/types/permissions'

/** Children of the signed-in area (see ./app.ts). */
export const companyRoutes: RouteRecordRaw[] = [
  {
    path: 'company',
    name: 'company',
    component: () => import('@/pages/company/CompanySettingsPage.vue'),
    meta: { permission: Permission.TenantUpdate, titleKey: 'nav.company' },
  },
]
