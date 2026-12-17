<script setup lang="ts">
import { CircleAlertIcon, LoaderCircleIcon } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'

import { tenantsApi } from '@/api'
import FormField from '@/components/forms/FormField.vue'
import { Button } from '@/components/ui/button'
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import { useForm } from '@/composables/useForm'
import { useFormat } from '@/composables/useFormat'
import { formatBasisPoints, parseBasisPoints } from '@/lib/basisPoints'
import { useTenantStore } from '@/stores/tenant'
import { CURRENCIES } from '@/types/tenant'

const { t } = useI18n()
const { currencyName } = useFormat()
const store = useTenantStore()

/** `tax_rate` is the text typed by the user (a percentage), not basis points. */
const { values, errors, generalError, processing, submit, setError, clearError } = useForm({
  name: store.current?.name ?? '',
  currency: store.current?.currency ?? '',
  tax_rate: formatBasisPoints(store.current?.tax_rate ?? 0),
})

const dirty = computed(
  () =>
    values.name.trim() !== store.current?.name ||
    values.currency !== store.current.currency ||
    parseBasisPoints(values.tax_rate) !== store.current.tax_rate,
)

function onCurrencyChange(value: unknown): void {
  values.currency = String(value)
  clearError('currency')
}

async function onSubmit(): Promise<void> {
  const taxRate = parseBasisPoints(values.tax_rate)
  if (taxRate === null) {
    setError('tax_rate', t('company.settings.invalidTaxRate'))
    return
  }

  const updated = await submit(({ name, currency }) =>
    tenantsApi.update({ name: name.trim(), currency, tax_rate: taxRate }),
  )
  if (!updated) return

  store.updateCurrent(updated)
  values.name = updated.name
  values.tax_rate = formatBasisPoints(updated.tax_rate)
  toast.success(t('company.settings.saved'))
}
</script>

<template>
  <Card aria-labelledby="company-info-title" role="region" data-test="company-info">
    <form
      class="flex flex-col gap-4"
      novalidate
      :aria-busy="processing"
      data-test="company-form"
      @submit.prevent="onSubmit"
    >
      <CardHeader>
        <CardTitle
          ><h2 id="company-info-title">{{ t('company.settings.title') }}</h2></CardTitle
        >
        <CardDescription>{{ t('company.settings.description') }}</CardDescription>
      </CardHeader>

      <CardContent class="grid gap-4">
        <div
          v-if="generalError"
          role="alert"
          class="border-destructive/30 bg-destructive/10 text-destructive flex items-start gap-2 rounded-lg border px-3 py-2 text-sm"
          data-test="general-error"
        >
          <CircleAlertIcon class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
          <p>{{ generalError }}</p>
        </div>

        <FormField
          id="company-name"
          v-slot="field"
          :label="t('company.settings.name')"
          :error="errors.name"
        >
          <Input
            :id="field.id"
            v-model="values.name"
            name="name"
            autocomplete="organization"
            required
            :aria-invalid="field.invalid"
            :aria-describedby="field.describedBy"
            @update:model-value="clearError('name')"
          />
        </FormField>

        <div class="grid items-start gap-4 sm:grid-cols-2">
          <FormField
            id="company-currency"
            v-slot="field"
            :label="t('company.settings.currency')"
            :error="errors.currency"
          >
            <Select :model-value="values.currency" @update:model-value="onCurrencyChange">
              <SelectTrigger
                :id="field.id"
                class="w-full"
                :aria-invalid="field.invalid"
                :aria-describedby="field.describedBy"
              >
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="code in CURRENCIES" :key="code" :value="code">
                  {{ currencyName(code) }} (<bdi>{{ code }}</bdi
                  >)
                </SelectItem>
              </SelectContent>
            </Select>
          </FormField>

          <FormField
            id="company-tax-rate"
            v-slot="field"
            :label="t('company.settings.taxRate')"
            :description="t('company.settings.taxRateHint')"
            :error="errors.tax_rate"
          >
            <Input
              :id="field.id"
              v-model="values.tax_rate"
              name="tax_rate"
              inputmode="decimal"
              autocomplete="off"
              dir="ltr"
              class="text-start"
              required
              :aria-invalid="field.invalid"
              :aria-describedby="field.describedBy"
              @update:model-value="clearError('tax_rate')"
            />
          </FormField>
        </div>
      </CardContent>

      <CardFooter class="justify-end">
        <Button type="submit" :disabled="processing || !dirty" data-test="company-submit">
          <LoaderCircleIcon
            v-if="processing"
            class="animate-spin"
            aria-hidden="true"
            data-icon="inline-start"
          />
          {{ processing ? t('company.settings.saving') : t('company.settings.save') }}
        </Button>
      </CardFooter>
    </form>
  </Card>
</template>
