<script setup>
import { computed } from "vue";
import { initials } from "@/lib/format";

const props = defineProps({
  person: { type: Object, required: true },
  size: { type: String, default: "md" },
});

const SIZES = {
  sm: "size-7 text-[0.625rem]",
  md: "size-9 text-xs",
  lg: "size-12 text-sm",
};

const label = computed(() =>
  initials(props.person.first_name, props.person.last_name),
);
</script>

<template>
  <span
    :class="[
      SIZES[size],
      'inline-flex shrink-0 items-center justify-center rounded-full border border-line bg-sunken font-semibold tracking-wide text-ink-muted select-none',
    ]"
    aria-hidden="true"
  >
    {{ label }}
  </span>
</template>
