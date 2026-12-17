<script setup lang="ts">
import { UserIcon } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

import { profileApi } from '@/api'
import ImageUploadCard from '@/components/forms/ImageUploadCard.vue'
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { initials } from '@/lib/initials'
import { useAuthStore } from '@/stores/auth'

const { t } = useI18n()
const auth = useAuthStore()

const userInitials = computed(() => initials(auth.user?.name))
const avatarUrl = computed(() => auth.user?.avatar_url ?? null)
</script>

<template>
  <ImageUploadCard
    id="profile-avatar"
    field="avatar"
    messages="profile.avatar"
    shape="circle"
    :image-url="avatarUrl"
    :upload="profileApi.uploadAvatar"
    :remove="profileApi.removeAvatar"
    @updated="auth.setUser"
  >
    <Avatar class="size-28 text-3xl" data-test="avatar-current">
      <AvatarImage v-if="avatarUrl" :src="avatarUrl" :alt="t('profile.avatar.current')" />
      <AvatarFallback data-test="avatar-initials">
        <template v-if="userInitials">{{ userInitials }}</template>
        <UserIcon v-else class="size-10" aria-hidden="true" />
      </AvatarFallback>
    </Avatar>
  </ImageUploadCard>
</template>
