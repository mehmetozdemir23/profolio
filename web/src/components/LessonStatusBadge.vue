<script setup>
import { computed } from "vue";
import UiBadge from "@/components/ui/UiBadge.vue";
import { LESSON_STATUS } from "@/lib/lessons";

const props = defineProps({
  status: { type: String, required: true },
});

const meta = computed(() => LESSON_STATUS[props.status]);
</script>

<template>
  <UiBadge :tone="meta.tone">{{ meta.label }}</UiBadge>
</template>
