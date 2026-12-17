<script setup lang="ts">
import { Building2Icon } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

import { tenantsApi } from '@/api'
import ImageUploadCard from '@/components/forms/ImageUploadCard.vue'
import { useTenantStore } from '@/stores/tenant'

const { t } = useI18n()
const store = useTenantStore()

const logoUrl = computed(() => store.current?.logo_url ?? null)
</script>

<template>
  <ImageUploadCard
    id="company-logo"
    field="logo"
    messages="company.logo"
    shape="square"
    :image-url="logoUrl"
    :upload="tenantsApi.uploadLogo"
    :remove="tenantsApi.removeLogo"
    @updated="store.updateCurrent"
  >
    <div
      class="bg-muted text-muted-foreground flex size-28 items-center justify-center overflow-hidden rounded-lg"
      data-test="logo-current"
    >
      <img
        v-if="logoUrl"
        :src="logoUrl"
        :alt="t('company.logo.current')"
        class="size-full object-contain"
      />
      <Building2Icon v-else class="size-10" aria-hidden="true" />
    </div>
  </ImageUploadCard>
</template>
