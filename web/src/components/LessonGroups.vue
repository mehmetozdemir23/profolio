<script setup>
import { computed } from "vue";
import LessonItem from "@/components/LessonItem.vue";
import { formatDayLabel } from "@/lib/format";
import { groupByDay } from "@/lib/lessons";

const props = defineProps({
  lessons: { type: Array, required: true },
  showStudent: { type: Boolean, default: true },
});

const emit = defineEmits(["complete", "cancel", "renew", "report"]);

const groups = computed(() => groupByDay(props.lessons));
</script>

<template>
  <div class="@container border-t border-line">
    <section v-for="group in groups" :key="group.key">
      <h3 class="gutter eyebrow border-b border-line bg-sunken/60 py-2">
        {{ formatDayLabel(group.key) }}
      </h3>
      <div class="divide-y divide-line">
        <LessonItem
          v-for="lesson in group.lessons"
          :key="lesson.id"
          :lesson="lesson"
          :show-student="showStudent"
          @complete="emit('complete', $event)"
          @cancel="emit('cancel', $event)"
          @renew="emit('renew', $event)"
          @report="emit('report', $event)"
        />
      </div>
    </section>
  </div>
</template>
