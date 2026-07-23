<script setup>
import { useId } from "vue";

defineProps({
  label: { type: String, required: true },
  error: { type: String, default: null },
  hint: { type: String, default: null },
});

const id = useId();
</script>

<template>
  <div class="space-y-1.5">
    <label :for="id" class="block text-[0.8125rem] font-medium text-ink">
      {{ label }}
    </label>
    <slot :id="id" :invalid="Boolean(error)" />
    <p v-if="error" class="text-[0.8125rem] text-danger">{{ error }}</p>
    <p v-else-if="hint" class="text-[0.8125rem] text-ink-faint">{{ hint }}</p>
  </div>
</template>
