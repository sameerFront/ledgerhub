<script setup lang="ts" generic="T">
import {
  CircleAlertIcon,
  ImageUpIcon,
  LoaderCircleIcon,
  Trash2Icon,
  UploadIcon,
  XIcon,
} from '@lucide/vue'
import { computed, onBeforeUnmount, ref, useTemplateRef } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'

import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/components/ui/dialog'
import { useForm } from '@/composables/useForm'
import { useFormat } from '@/composables/useFormat'

import { checkImageFile, IMAGE_ACCEPT, IMAGE_MAX_KILOBYTES } from './imageRules'

/**
 * Choose, preview, upload and remove one image. The default slot shows the
 * current image; `messages` is the locale section with all the texts.
 */
const props = defineProps<{
  /** Prefix of the element ids, e.g. `profile-avatar`. */
  id: string
  /** Request field the API reports errors on; also the `data-test` prefix. */
  field: 'avatar' | 'logo'
  messages: 'profile.avatar' | 'company.logo'
  imageUrl: string | null
  shape: 'circle' | 'square'
  upload: (file: File) => Promise<T>
  remove: () => Promise<T>
}>()

/** The API's answer after a successful upload or removal. */
const emit = defineEmits<{ updated: [result: T] }>()

const { t } = useI18n()
const format = useFormat()

// Only used for its error mapping (422 → the field, network/500 → general).
const { errors, generalError, processing, submit, setError, clearErrors } = useForm({
  avatar: null,
  logo: null,
})

const fileInput = useTemplateRef<HTMLInputElement>('fileInput')
const selectedFile = ref<File | null>(null)
const previewUrl = ref<string | null>(null)
const pendingAction = ref<'upload' | 'remove' | null>(null)
const confirmOpen = ref(false)

const maxSize = computed(() =>
  format.number(IMAGE_MAX_KILOBYTES / 1024, { style: 'unit', unit: 'megabyte' }),
)
const error = computed(() => errors[props.field] ?? generalError.value)

function setPreview(file: File | null): void {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value)
  selectedFile.value = file
  previewUrl.value = file ? URL.createObjectURL(file) : null
}

function chooseFile(): void {
  fileInput.value?.click()
}

function onFileChange(event: Event): void {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0] ?? null
  // Allow picking the same file again after cancelling.
  input.value = ''
  if (!file) return

  clearErrors()
  const problem = checkImageFile(file)
  if (problem) {
    setPreview(null)
    setError(
      props.field,
      problem === 'type'
        ? t(`${props.messages}.invalidType`)
        : t(`${props.messages}.tooLarge`, { size: maxSize.value }),
    )
    return
  }
  setPreview(file)
}

function cancelPreview(): void {
  setPreview(null)
  clearErrors()
}

async function uploadFile(): Promise<void> {
  const file = selectedFile.value
  if (!file) return
  pendingAction.value = 'upload'
  const updated = await submit(() => props.upload(file))
  pendingAction.value = null
  if (!updated) return

  emit('updated', updated)
  setPreview(null)
  toast.success(t(`${props.messages}.uploaded`))
}

async function removeImage(): Promise<void> {
  confirmOpen.value = false
  pendingAction.value = 'remove'
  const updated = await submit(() => props.remove())
  pendingAction.value = null
  if (!updated) return

  emit('updated', updated)
  toast.success(t(`${props.messages}.removed`))
}

onBeforeUnmount(() => setPreview(null))
</script>

<template>
  <Card :aria-labelledby="`${id}-title`" role="region" :data-test="id">
    <CardHeader>
      <CardTitle
        ><h2 :id="`${id}-title`">{{ t(`${messages}.title`) }}</h2></CardTitle
      >
      <CardDescription :id="`${id}-description`">
        {{ t(`${messages}.description`, { size: maxSize }) }}
      </CardDescription>
    </CardHeader>

    <CardContent class="flex flex-col items-center gap-4 text-center">
      <div class="relative">
        <div
          v-if="previewUrl"
          class="ring-primary ring-offset-background size-28 overflow-hidden ring-2 ring-offset-2"
          :class="shape === 'circle' ? 'rounded-full' : 'rounded-lg'"
        >
          <img
            :src="previewUrl"
            :alt="t(`${messages}.preview`)"
            class="size-full"
            :class="shape === 'circle' ? 'object-cover' : 'object-contain'"
            :data-test="`${field}-preview`"
          />
        </div>
        <slot v-else />
        <div
          v-if="pendingAction"
          class="bg-background/70 absolute inset-0 flex items-center justify-center"
          :class="shape === 'circle' ? 'rounded-full' : 'rounded-lg'"
          :data-test="`${field}-spinner`"
        >
          <LoaderCircleIcon class="text-primary size-8 animate-spin" aria-hidden="true" />
        </div>
      </div>

      <p
        class="text-muted-foreground min-h-0 text-xs empty:hidden"
        aria-live="polite"
        :data-test="`${field}-status`"
      >
        {{ previewUrl ? t(`${messages}.previewHint`) : '' }}
      </p>

      <p
        v-if="error"
        :id="`${id}-error`"
        role="alert"
        class="text-destructive flex items-start gap-1.5 text-start text-xs"
        :data-test="`${field}-error`"
      >
        <CircleAlertIcon class="size-4 shrink-0" aria-hidden="true" />
        {{ error }}
      </p>

      <input
        ref="fileInput"
        type="file"
        :name="field"
        class="sr-only"
        tabindex="-1"
        aria-hidden="true"
        :accept="IMAGE_ACCEPT"
        :data-test="`${field}-input`"
        @change="onFileChange"
      />

      <div v-if="previewUrl" class="flex flex-wrap justify-center gap-2">
        <Button
          type="button"
          :disabled="processing"
          :data-test="`${field}-upload`"
          @click="uploadFile"
        >
          <LoaderCircleIcon
            v-if="pendingAction === 'upload'"
            class="animate-spin"
            aria-hidden="true"
            data-icon="inline-start"
          />
          <UploadIcon v-else aria-hidden="true" data-icon="inline-start" />
          {{ pendingAction === 'upload' ? t(`${messages}.uploading`) : t(`${messages}.upload`) }}
        </Button>
        <Button
          type="button"
          variant="outline"
          :disabled="processing"
          :data-test="`${field}-cancel`"
          @click="cancelPreview"
        >
          <XIcon aria-hidden="true" data-icon="inline-start" />
          {{ t('common.cancel') }}
        </Button>
      </div>

      <div v-else class="flex flex-wrap justify-center gap-2">
        <Button
          type="button"
          variant="outline"
          :disabled="processing"
          :aria-describedby="error ? `${id}-description ${id}-error` : `${id}-description`"
          :data-test="`${field}-choose`"
          @click="chooseFile"
        >
          <ImageUpIcon aria-hidden="true" data-icon="inline-start" />
          {{ imageUrl ? t(`${messages}.change`) : t(`${messages}.choose`) }}
        </Button>
        <Dialog v-if="imageUrl" v-model:open="confirmOpen">
          <DialogTrigger as-child>
            <Button
              type="button"
              variant="destructive"
              :disabled="processing"
              :data-test="`${field}-remove`"
            >
              <LoaderCircleIcon
                v-if="pendingAction === 'remove'"
                class="animate-spin"
                aria-hidden="true"
                data-icon="inline-start"
              />
              <Trash2Icon v-else aria-hidden="true" data-icon="inline-start" />
              {{ pendingAction === 'remove' ? t(`${messages}.removing`) : t(`${messages}.remove`) }}
            </Button>
          </DialogTrigger>
          <DialogContent :show-close-button="false" :data-test="`${field}-remove-dialog`">
            <DialogHeader>
              <DialogTitle>{{ t(`${messages}.confirmTitle`) }}</DialogTitle>
              <DialogDescription>{{ t(`${messages}.confirmDescription`) }}</DialogDescription>
            </DialogHeader>
            <DialogFooter>
              <DialogClose as-child>
                <Button type="button" variant="outline" :data-test="`${field}-remove-cancel`">
                  {{ t('common.cancel') }}
                </Button>
              </DialogClose>
              <Button
                type="button"
                variant="destructive"
                :data-test="`${field}-remove-confirm`"
                @click="removeImage"
              >
                {{ t(`${messages}.confirmRemove`) }}
              </Button>
            </DialogFooter>
          </DialogContent>
        </Dialog>
      </div>
    </CardContent>
  </Card>
</template>
