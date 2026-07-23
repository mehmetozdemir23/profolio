<script setup>
import { control } from "./control";

defineProps({
  invalid: Boolean,
});

const model = defineModel({ type: [String, Number], default: "" });
</script>

<template>
  <input
    v-model="model"
    :aria-invalid="invalid"
    :class="[control, 'h-9.5']"
  />
</template>
