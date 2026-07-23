<script setup>
import { computed } from "vue";
import { ChevronLeft, ChevronRight } from "@lucide/vue";
import UiButton from "@/components/ui/UiButton.vue";
import { WEEKDAYS, addMonths, dayKey, monthGrid, startOfMonth } from "@/lib/calendar";
import { formatMonth, formatTime } from "@/lib/format";
import { indexByDay } from "@/lib/lessons";

const props = defineProps({
  lessons: { type: Array, default: () => [] },
  loading: Boolean,
});

const month = defineModel("month", { type: Date, required: true });
const selected = defineModel("selected", { type: String, default: null });

const CHIP = {
  scheduled: "bg-accent-soft text-accent",
  completed: "bg-ok-soft text-ok",
  cancelled: "bg-sunken text-ink-faint line-through",
};

const DOT = {
  scheduled: "bg-accent",
  completed: "bg-ok",
  cancelled: "bg-ink-faint",
};

const cells = computed(() => {
  const byDay = indexByDay(props.lessons);

  return monthGrid(month.value).map((cell) => ({
    ...cell,
    lessons: byDay.get(cell.key) ?? [],
  }));
});

function goToToday() {
  const now = new Date();

  month.value = startOfMonth(now);
  selected.value = dayKey(now);
}
</script>

<template>
  <section class="@container surface-card shadow-card overflow-hidden">
    <!-- Mêmes gouttière et hauteur d'en-tête que `UiCard`. -->
    <header class="gutter flex min-h-14 items-center gap-2 py-3">
      <!-- Le retrait compense le rembourrage des chevrons. -->
      <div class="-ml-1.5 flex items-center">
        <button
          type="button"
          class="rounded-md p-1.5 text-ink-faint transition-colors hover:bg-sunken hover:text-ink"
          aria-label="Mois précédent"
          @click="month = addMonths(month, -1)"
        >
          <ChevronLeft class="size-4" />
        </button>
        <button
          type="button"
          class="rounded-md p-1.5 text-ink-faint transition-colors hover:bg-sunken hover:text-ink"
          aria-label="Mois suivant"
          @click="month = addMonths(month, 1)"
        >
          <ChevronRight class="size-4" />
        </button>
      </div>

      <h2 class="min-w-0 flex-1 truncate text-sm font-semibold tracking-tight">
        {{ formatMonth(month) }}
      </h2>

      <!-- Le chargement se dit ici plutôt qu'en vidant la grille. -->
      <span
        v-if="loading"
        class="eyebrow hidden sm:inline"
        aria-live="polite"
      >
        Chargement
      </span>
      <UiButton class="-mr-2.5" variant="ghost" size="sm" @click="goToToday">
        Aujourd'hui
      </UiButton>
    </header>

    <div class="grid grid-cols-7 border-y border-line bg-sunken/60">
      <span v-for="day in WEEKDAYS" :key="day" class="eyebrow py-2 text-center">
        <span class="sm:hidden">{{ day.charAt(0) }}</span>
        <span class="hidden sm:inline">{{ day }}</span>
      </span>
    </div>

    <!-- `gap-px` sur fond de filet : les séparateurs sont le fond qui
         transparaît, pas 42 bordures à faire coïncider. -->
    <div class="grid grid-cols-7 gap-px bg-line">
      <button
        v-for="cell in cells"
        :key="cell.key"
        type="button"
        class="relative flex min-h-14 flex-col items-start gap-1 p-1 text-left transition-colors duration-150 sm:min-h-26 sm:p-2"
        :class="[
          cell.inMonth ? 'bg-surface' : 'bg-sunken/50',
          selected === cell.key
            ? 'z-10 inset-ring-2 inset-ring-accent'
            : 'hover:bg-sunken',
        ]"
        :aria-pressed="selected === cell.key"
        @click="selected = cell.key"
      >
        <span
          class="tabular flex size-5 shrink-0 items-center justify-center rounded-full text-[0.6875rem] sm:size-6 sm:text-xs"
          :class="
            cell.isToday
              ? 'bg-ink font-semibold text-ink-inverse'
              : cell.inMonth
                ? 'font-medium text-ink'
                : 'text-ink-faint'
          "
        >
          {{ cell.number }}
        </span>

        <!-- Sous `sm`, une case fait 40px : des pastilles, pas des libellés. -->
        <span class="flex flex-wrap gap-0.5 px-0.5 sm:hidden">
          <span
            v-for="lesson in cell.lessons.slice(0, 4)"
            :key="lesson.id"
            class="size-1.5 rounded-full"
            :class="DOT[lesson.status]"
          />
        </span>

        <span class="hidden w-full min-w-0 flex-col gap-0.5 sm:flex">
          <span
            v-for="lesson in cell.lessons.slice(0, 2)"
            :key="lesson.id"
            class="tabular truncate rounded px-1 py-0.5 text-[0.625rem] leading-tight"
            :class="CHIP[lesson.status]"
          >
            {{ formatTime(lesson.starts_at) }}
            {{ lesson.student?.first_name ?? "" }}
          </span>
          <span
            v-if="cell.lessons.length > 2"
            class="px-1 text-[0.625rem] text-ink-faint"
          >
            +{{ cell.lessons.length - 2 }}
          </span>
        </span>

        <span class="sr-only">{{ cell.lessons.length }} cours</span>
      </button>
    </div>
  </section>
</template>
