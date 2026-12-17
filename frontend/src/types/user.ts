import type { PermissionName } from './permissions'
import type { Tenant } from './tenant'

/** The authenticated user, as returned by Laravel's `UserResource`. */
export interface User {
  id: number
  name: string
  email: string
  email_verified_at: string | null
  /** Added by the profile API; absent on older payloads. */
  avatar_url?: string | null
  created_at: string | null
  /** The company the user is working in; null when they have none. */
  current_tenant: Tenant | null
  /** What the user may do in `current_tenant`. */
  permissions: PermissionName[]
}

export interface LoginPayload {
  email: string
  password: string
  remember?: boolean
}

export interface RegisterPayload {
  name: string
  /** The company to create; the new user becomes its Owner. */
  company_name: string
  email: string
  password: string
  password_confirmation: string
}

export interface ResetPasswordPayload {
  token: string
  email: string
  password: string
  password_confirmation: string
}

export interface ProfilePayload {
  name: string
  email: string
}

export interface UpdatePasswordPayload {
  current_password: string
  password: string
  password_confirmation: string
}
