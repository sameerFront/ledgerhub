<script setup lang="ts">
import { useI18n } from 'vue-i18n'

import CompanyInfoCard from '@/components/company/CompanyInfoCard.vue'
import CompanyLogoCard from '@/components/company/CompanyLogoCard.vue'

const { t } = useI18n()
</script>

<template>
  <div class="mx-auto grid w-full max-w-5xl gap-6" data-test="company-page">
    <p class="text-muted-foreground text-sm">{{ t('company.description') }}</p>

    <div class="grid items-start gap-6 lg:grid-cols-3">
      <CompanyInfoCard class="lg:col-span-2" />
      <CompanyLogoCard />
    </div>
  </div>
</template>
