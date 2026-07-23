<script setup>
import { control } from "./control";

defineProps({
  invalid: Boolean,
  rows: { type: Number, default: 4 },
});

const model = defineModel({ type: String, default: "" });
</script>

<template>
  <textarea
    v-model="model"
    :rows="rows"
    :aria-invalid="invalid"
    :class="[control, 'resize-y py-2 leading-relaxed']"
  />
</template>
