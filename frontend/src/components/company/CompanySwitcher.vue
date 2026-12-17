<script setup lang="ts">
import { Building2Icon, ChevronsUpDownIcon, LoaderCircleIcon } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuLabel,
  DropdownMenuRadioGroup,
  DropdownMenuRadioItem,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import type { Tenant } from '@/types/tenant'

/** Company menu in the header; nothing to switch (and nothing shown) with one company. */
const props = defineProps<{ tenants: Tenant[]; current: Tenant | null; switching: boolean }>()

const emit = defineEmits<{ switch: [id: number] }>()

const { t } = useI18n()

const visible = computed(() => props.tenants.length > 1)

function onSelect(value: unknown): void {
  const id = Number(value)
  if (id !== props.current?.id) emit('switch', id)
}
</script>

<template>
  <DropdownMenu v-if="visible">
    <DropdownMenuTrigger as-child>
      <Button
        variant="outline"
        size="sm"
        :disabled="switching"
        :aria-busy="switching"
        data-test="company-switcher"
      >
        <LoaderCircleIcon v-if="switching" class="animate-spin" aria-hidden="true" />
        <Building2Icon v-else aria-hidden="true" />
        <!-- The trailing space is part of the name; Vue would drop a whitespace-only text node. -->
        <span class="sr-only">{{ `${t('company.switcher.label')} ` }}</span>
        <bdi class="max-w-40 truncate max-sm:sr-only">{{
          current?.name ?? t('company.switcher.none')
        }}</bdi>
        <ChevronsUpDownIcon class="text-muted-foreground max-sm:hidden" aria-hidden="true" />
      </Button>
    </DropdownMenuTrigger>

    <DropdownMenuContent align="end" class="w-64" data-test="company-switcher-content">
      <DropdownMenuLabel>{{ t('company.switcher.title') }}</DropdownMenuLabel>
      <DropdownMenuRadioGroup
        :model-value="String(current?.id ?? '')"
        @update:model-value="onSelect"
      >
        <DropdownMenuRadioItem
          v-for="tenant in tenants"
          :key="tenant.id"
          :value="String(tenant.id)"
          :data-test="`company-${tenant.id}`"
        >
          <span class="grid min-w-0">
            <bdi class="truncate">{{ tenant.name }}</bdi>
            <span class="text-muted-foreground text-xs">{{ t(`roles.${tenant.role}`) }}</span>
          </span>
        </DropdownMenuRadioItem>
      </DropdownMenuRadioGroup>
    </DropdownMenuContent>
  </DropdownMenu>
</template>
