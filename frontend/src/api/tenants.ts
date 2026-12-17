import type { Tenant, TenantSettingsPayload } from '@/types/tenant'
import type { User } from '@/types/user'

import { http } from './http'

interface Wrapped<T> {
  data: T
}

/** The user's companies, and the settings of the current one. */
export const tenantsApi = {
  async list(): Promise<Tenant[]> {
    const response = await http.get<Wrapped<Tenant[]>>('/tenants')
    return response.data.data
  },

  /** Returns the user: their permissions change with the company. */
  async switchTo(id: number): Promise<User> {
    const response = await http.post<Wrapped<User>>(`/tenants/${id}/switch`)
    return response.data.data
  },

  async update(payload: TenantSettingsPayload): Promise<Tenant> {
    const response = await http.put<Wrapped<Tenant>>('/tenant', payload)
    return response.data.data
  },

  /** Multipart upload; the server validates type and size (422 on `logo`). */
  async uploadLogo(file: File): Promise<Tenant> {
    const body = new FormData()
    body.append('logo', file)
    const response = await http.post<Wrapped<Tenant>>('/tenant/logo', body)
    return response.data.data
  },

  async removeLogo(): Promise<Tenant> {
    const response = await http.delete<Wrapped<Tenant>>('/tenant/logo')
    return response.data.data
  },
}
