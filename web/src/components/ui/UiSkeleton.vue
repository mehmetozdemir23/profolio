<script setup>
defineProps({
  lines: { type: Number, default: 3 },
});
</script>

<template>
  <div class="space-y-3" role="status" aria-label="Chargement">
    <div
      v-for="line in lines"
      :key="line"
      class="h-4 animate-pulse rounded bg-sunken"
      :style="{ width: `${100 - (line % 3) * 14}%` }"
    />
  </div>
</template>
