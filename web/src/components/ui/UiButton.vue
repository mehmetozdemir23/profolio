<script setup>
import { computed } from "vue";
import { RouterLink } from "vue-router";
import { LoaderCircle } from "@lucide/vue";

const props = defineProps({
  variant: { type: String, default: "secondary" },
  size: { type: String, default: "md" },
  to: { type: [String, Object], default: null },
  type: { type: String, default: "button" },
  loading: Boolean,
  disabled: Boolean,
  block: Boolean,
});

const VARIANTS = {
  // Une seule action principale par écran.
  primary:
    "bg-ink text-ink-inverse border border-ink hover:opacity-88 active:opacity-95",
  secondary:
    "bg-surface text-ink border border-line hover:bg-sunken hover:border-line-strong",
  ghost:
    "text-ink-muted border border-transparent hover:bg-sunken hover:text-ink",
  danger:
    "bg-surface text-danger border border-danger-line hover:bg-danger-soft",
};

const SIZES = {
  sm: "h-8 px-2.5 text-[0.8125rem] gap-1.5 rounded-md",
  md: "h-9.5 px-3.5 text-sm gap-2 rounded-md",
  lg: "h-11 px-5 text-[0.9375rem] gap-2 rounded-lg",
  // Carré à la hauteur de `md` : les deux se côtoient dans les barres d'action.
  icon: "size-9.5 justify-center rounded-md",
};

const classes = computed(() => [
  "inline-flex items-center font-medium whitespace-nowrap select-none",
  "transition-[background-color,border-color,opacity,transform] duration-150 ease-out",
  "active:scale-[0.985] disabled:pointer-events-none disabled:opacity-45",
  SIZES[props.size],
  VARIANTS[props.variant],
  props.block && "w-full justify-center",
]);

const inert = computed(() => props.disabled || props.loading);
</script>

<template>
  <RouterLink v-if="to" :to="to" :class="classes">
    <slot />
  </RouterLink>
  <button v-else :type="type" :class="classes" :disabled="inert">
    <LoaderCircle v-if="loading" class="size-4 shrink-0 animate-spin" />
    <slot v-else name="icon" />
    <slot />
  </button>
</template>
