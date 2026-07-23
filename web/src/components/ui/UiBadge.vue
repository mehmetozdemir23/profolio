<script setup>
import { computed } from "vue";

const props = defineProps({
  tone: { type: String, default: "neutral" },
});

const TONES = {
  neutral: "bg-sunken text-ink-muted border-line",
  info: "bg-accent-soft text-accent border-accent-line",
  ok: "bg-ok-soft text-ok border-ok-line",
  warn: "bg-warn-soft text-warn border-warn-line",
  danger: "bg-danger-soft text-danger border-danger-line",
};

const classes = computed(() => TONES[props.tone] ?? TONES.neutral);
</script>

<template>
  <span
    :class="[
      classes,
      'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.6875rem] font-medium whitespace-nowrap',
    ]"
  >
    <slot />
  </span>
</template>
