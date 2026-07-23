<script setup>
import { CircleAlert, CircleCheck, X } from "@lucide/vue";
import { dismiss, toasts } from "@/stores/toast";
</script>

<template>
  <Teleport to="body">
    <div
      class="pointer-events-none fixed inset-x-0 bottom-0 z-[60] flex flex-col items-center gap-2 p-4 sm:inset-x-auto sm:right-0 sm:items-end"
      role="status"
      aria-live="polite"
    >
      <TransitionGroup
        enter-active-class="transition duration-200 ease-out"
        leave-active-class="transition duration-150 ease-out absolute"
        enter-from-class="opacity-0 translate-y-2"
        leave-to-class="opacity-0 translate-y-1"
        move-class="transition-transform duration-200 ease-out"
      >
        <div
          v-for="toast in toasts.items"
          :key="toast.id"
          class="surface-card shadow-pop pointer-events-auto flex w-full max-w-sm items-start gap-2.5 px-3.5 py-3"
        >
          <component
            :is="toast.tone === 'success' ? CircleCheck : CircleAlert"
            class="mt-px size-4 shrink-0"
            :class="toast.tone === 'success' ? 'text-ok' : 'text-danger'"
          />
          <p class="flex-1 text-[0.8125rem] leading-snug text-ink">
            {{ toast.message }}
          </p>
          <button
            type="button"
            class="rounded p-0.5 text-ink-faint transition-colors hover:text-ink"
            aria-label="Fermer"
            @click="dismiss(toast.id)"
          >
            <X class="size-3.5" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>
