/**
 * Mirrors the backend enums (App\Enums\Permission, App\Enums\TenantRole).
 * The API is the source of truth: these only give the UI type-safe names.
 */
export const Permission = {
  DashboardView: 'dashboard.view',
  ActivityView: 'activity.view',
  TenantUpdate: 'tenant.update',
} as const

export type PermissionName = (typeof Permission)[keyof typeof Permission]

/** Roles are per company: the same user can be Owner of one and Viewer in another. */
export const TenantRole = {
  Owner: 'owner',
  Accountant: 'accountant',
  Viewer: 'viewer',
} as const

export type TenantRoleName = (typeof TenantRole)[keyof typeof TenantRole]
