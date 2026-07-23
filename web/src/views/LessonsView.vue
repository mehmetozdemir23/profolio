<script setup>
import { computed, onMounted, reactive, ref, watch } from "vue";
import { CalendarDays, CalendarX, List, Search } from "@lucide/vue";
import CalendarMonth from "@/components/CalendarMonth.vue";
import LessonGroups from "@/components/LessonGroups.vue";
import LessonItem from "@/components/LessonItem.vue";
import LessonReportModal from "@/components/LessonReportModal.vue";
import PageHeader from "@/components/PageHeader.vue";
import UiCard from "@/components/ui/UiCard.vue";
import UiEmpty from "@/components/ui/UiEmpty.vue";
import UiInput from "@/components/ui/UiInput.vue";
import UiSkeleton from "@/components/ui/UiSkeleton.vue";
import { useLessonActions } from "@/composables/useLessonActions";
import { api } from "@/lib/api";
import { dayKey, startOfMonth } from "@/lib/calendar";
import { formatDayLabel } from "@/lib/format";
import { lessonDay } from "@/lib/lessons";
import { notify } from "@/stores/toast";

const MODES = [
  { value: "calendar", label: "Calendrier", icon: CalendarDays },
  { value: "list", label: "Liste", icon: List },
];

const FILTERS = [
  { value: "upcoming", label: "À venir" },
  { value: "past", label: "Passés" },
  { value: "", label: "Tous" },
];

const segment =
  "rounded-[0.3125rem] px-3 py-1.5 text-[0.8125rem] font-medium transition-colors duration-150";
const segmentOn = "bg-surface text-ink shadow-card";
const segmentOff = "text-ink-muted hover:text-ink";

const lessons = ref([]);
const loading = ref(true);

const mode = ref("calendar");
const month = ref(startOfMonth(new Date()));
const selected = ref(dayKey(new Date()));

const query = reactive({ filter: "upcoming", from: "", to: "", search: "" });

// Les filtres décident de ce qui est chargé, le mode seulement du rendu :
// changer de mois ne relance donc aucune requête.
async function load() {
  loading.value = true;

  try {
    lessons.value = await api.get("/lessons", { ...query });
  } catch (error) {
    notify.error(error.message);
  } finally {
    loading.value = false;
  }
}

// La recherche part au serveur, mais seulement quand la frappe s'arrête.
let debounce;
watch(query, () => {
  clearTimeout(debounce);
  debounce = setTimeout(load, 250);
});

const selectedLessons = computed(() =>
  lessons.value.filter((lesson) => lessonDay(lesson) === selected.value),
);

const { reported, complete, cancel, renew, report } = useLessonActions(load);

onMounted(load);
</script>

<template>
  <div>
    <PageHeader
      eyebrow="Agenda"
      title="Cours"
      description="Tous les créneaux, à venir comme passés."
    >
      <template #action>
        <div
          class="inline-flex rounded-md border border-line bg-sunken p-0.5"
          role="tablist"
          aria-label="Affichage"
        >
          <button
            v-for="option in MODES"
            :key="option.value"
            type="button"
            role="tab"
            :aria-selected="mode === option.value"
            :class="[
              segment,
              'flex items-center gap-1.5',
              mode === option.value ? segmentOn : segmentOff,
            ]"
            @click="mode = option.value"
          >
            <component :is="option.icon" class="size-3.5" />
            {{ option.label }}
          </button>
        </div>
      </template>
    </PageHeader>

    <!-- Une seule barre de filtres, pour les deux modes. -->
    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
      <div
        class="inline-flex self-start rounded-md border border-line bg-sunken p-0.5"
        role="tablist"
        aria-label="Période"
      >
        <button
          v-for="option in FILTERS"
          :key="option.label"
          type="button"
          role="tab"
          :aria-selected="query.filter === option.value"
          :class="[segment, query.filter === option.value ? segmentOn : segmentOff]"
          @click="query.filter = option.value"
        >
          {{ option.label }}
        </button>
      </div>

      <div class="relative min-w-0 flex-1 sm:min-w-48">
        <Search
          class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-faint"
        />
        <UiInput
          v-model="query.search"
          type="search"
          class="pl-9"
          placeholder="Rechercher dans les comptes rendus…"
          aria-label="Rechercher dans les comptes rendus"
        />
      </div>

      <div class="flex min-w-0 items-center gap-2">
        <UiInput
          v-model="query.from"
          type="date"
          class="min-w-0 flex-1 sm:w-auto sm:flex-none"
          aria-label="À partir du"
        />
        <span class="text-ink-faint">–</span>
        <UiInput
          v-model="query.to"
          type="date"
          class="min-w-0 flex-1 sm:w-auto sm:flex-none"
          aria-label="Jusqu'au"
        />
      </div>
    </div>

    <div
      v-if="mode === 'calendar'"
      class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_21rem]"
    >
      <CalendarMonth
        v-model:month="month"
        v-model:selected="selected"
        :lessons="lessons"
        :loading="loading"
      />

      <UiCard :title="formatDayLabel(selected)" flush>
        <div v-if="loading" class="gutter pb-4">
          <UiSkeleton :lines="2" />
        </div>

        <div
          v-else-if="selectedLessons.length"
          class="divide-y divide-line border-t border-line"
        >
          <LessonItem
            v-for="lesson in selectedLessons"
            :key="lesson.id"
            :lesson="lesson"
            @complete="complete"
            @cancel="cancel"
            @renew="renew"
            @report="report"
          />
        </div>

        <UiEmpty
          v-else
          :icon="CalendarX"
          title="Journée libre"
          description="Aucun cours n'est planifié ce jour-là."
        />
      </UiCard>
    </div>

    <UiCard v-else flush>
      <div v-if="loading" class="gutter py-4">
        <UiSkeleton :lines="5" />
      </div>

      <LessonGroups
        v-else-if="lessons.length"
        :lessons="lessons"
        @complete="complete"
        @cancel="cancel"
        @renew="renew"
        @report="report"
      />

      <UiEmpty
        v-else
        :icon="CalendarX"
        title="Aucun cours"
        description="Aucun créneau ne correspond à ces filtres."
      />
    </UiCard>

    <LessonReportModal v-model:lesson="reported" @saved="load" />
  </div>
</template>
