<script setup>
defineProps({
  label: { type: String, required: true },
  value: { type: [Number, String], required: true },
  icon: { type: [Object, Function], default: null },
});
</script>

<template>
  <div class="surface-card shadow-card p-4">
    <div class="flex items-center justify-between gap-3">
      <p class="eyebrow">{{ label }}</p>
      <component v-if="icon" :is="icon" class="size-3.5 text-ink-faint" />
    </div>
    <p class="tabular mt-2 text-2xl font-semibold tracking-tight">{{ value }}</p>
  </div>
</template>
