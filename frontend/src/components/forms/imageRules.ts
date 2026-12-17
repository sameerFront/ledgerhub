/**
 * Client-side mirror of the backend's UpdateAvatarRequest and
 * UpdateTenantLogoRequest (image, jpg/jpeg/png/webp,
 * max 2048 KB). Only a quick pre-check: the server stays the source of truth.
 */
export const IMAGE_MAX_KILOBYTES = 2048
export const IMAGE_MAX_BYTES = IMAGE_MAX_KILOBYTES * 1024
export const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'] as const
export const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'] as const

/** Value for the file input's `accept` attribute. */
export const IMAGE_ACCEPT = [
  ...IMAGE_MIME_TYPES,
  ...IMAGE_EXTENSIONS.map((extension) => `.${extension}`),
].join(',')

export type ImageProblem = 'type' | 'size'

/** Returns why `file` would be rejected, or null when it looks acceptable. */
export function checkImageFile(file: File): ImageProblem | null {
  const extension = file.name.split('.').pop()?.toLowerCase() ?? ''
  const typeOk = file.type
    ? (IMAGE_MIME_TYPES as readonly string[]).includes(file.type)
    : (IMAGE_EXTENSIONS as readonly string[]).includes(extension)
  if (!typeOk) return 'type'
  if (file.size > IMAGE_MAX_BYTES) return 'size'
  return null
}
