<script setup>
defineProps({
  icon: { type: [Object, Function], default: null },
  title: { type: String, required: true },
  description: { type: String, default: null },
});
</script>

<template>
  <div class="flex flex-col items-center px-6 py-14 text-center">
    <span
      v-if="icon"
      class="mb-4 flex size-11 items-center justify-center rounded-full border border-line bg-sunken text-ink-faint"
    >
      <component :is="icon" class="size-5" />
    </span>
    <p class="text-sm font-medium text-ink">{{ title }}</p>
    <p v-if="description" class="mt-1 max-w-sm text-[0.8125rem] text-ink-muted">
      {{ description }}
    </p>
    <div v-if="$slots.default" class="mt-5">
      <slot />
    </div>
  </div>
</template>
