<script setup>
import { ChevronDown } from "@lucide/vue";
import { control } from "./control";

defineOptions({ inheritAttrs: false });

defineProps({
  invalid: Boolean,
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: null },
});

const model = defineModel({ type: [String, Number], default: null });
</script>

<template>
  <div class="relative">
    <select
      v-bind="$attrs"
      v-model="model"
      :aria-invalid="invalid"
      :class="[control, 'h-9.5 cursor-pointer appearance-none pr-9']"
    >
      <option v-if="placeholder" :value="null" disabled>{{ placeholder }}</option>
      <option v-for="option in options" :key="option.value" :value="option.value">
        {{ option.label }}
      </option>
    </select>
    <ChevronDown
      class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-ink-faint"
    />
  </div>
</template>
