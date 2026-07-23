<script setup>
defineProps({
  eyebrow: { type: String, default: null },
  title: { type: String, required: true },
  description: { type: String, default: null },
});
</script>

<template>
  <header class="mb-6 flex flex-wrap items-end justify-between gap-4 sm:mb-8">
    <div class="min-w-0">
      <p v-if="eyebrow" class="eyebrow mb-2">{{ eyebrow }}</p>
      <h1 class="text-2xl font-semibold tracking-tight sm:text-[1.75rem]">
        {{ title }}
      </h1>
      <p v-if="description" class="mt-1.5 text-sm text-ink-muted">
        {{ description }}
      </p>
    </div>
    <slot name="action" />
  </header>
</template>
