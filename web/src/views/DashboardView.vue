<script setup>
import { onMounted, ref } from "vue";
import { CalendarDays, CalendarX, Clock, NotebookPen, Users } from "@lucide/vue";
import LessonItem from "@/components/LessonItem.vue";
import LessonReportModal from "@/components/LessonReportModal.vue";
import PageHeader from "@/components/PageHeader.vue";
import StatTile from "@/components/StatTile.vue";
import UiButton from "@/components/ui/UiButton.vue";
import UiCard from "@/components/ui/UiCard.vue";
import UiEmpty from "@/components/ui/UiEmpty.vue";
import UiSkeleton from "@/components/ui/UiSkeleton.vue";
import { useLessonActions } from "@/composables/useLessonActions";
import { api } from "@/lib/api";
import { formatDateFull, formatRelative, fullName } from "@/lib/format";
import { auth } from "@/stores/auth";
import { notify } from "@/stores/toast";

// Forme vide par défaut : le gabarit n'a pas à se garder d'un `data` absent.
const data = ref({
  lessons: [],
  recent_reports: [],
  week_count: 0,
  active_students: 0,
});
const loading = ref(true);

async function load() {
  try {
    data.value = await api.get("/dashboard");
  } catch (error) {
    notify.error(error.message);
  } finally {
    loading.value = false;
  }
}

const { reported, complete, cancel, renew, report } = useLessonActions(load);

onMounted(load);
</script>

<template>
  <div>
    <PageHeader
      :eyebrow="formatDateFull(new Date().toISOString())"
      :title="`Bonjour, ${auth.user?.first_name}`"
      description="Vos cours du jour et les derniers comptes rendus."
    />

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
      <StatTile
        label="Aujourd'hui"
        :value="loading ? '—' : data.lessons.length"
        :icon="Clock"
      />
      <StatTile
        label="Cette semaine"
        :value="loading ? '—' : data.week_count"
        :icon="CalendarDays"
      />
      <StatTile
        label="Élèves actifs"
        :value="loading ? '—' : data.active_students"
        :icon="Users"
        class="col-span-2 sm:col-span-1"
      />
    </div>

    <div class="mt-6 space-y-6">
      <UiCard title="Cours du jour" flush>
        <template #action>
          <UiButton class="-mr-2.5" to="/cours" variant="ghost" size="sm">
            Tout l'agenda
          </UiButton>
        </template>

        <div v-if="loading" class="gutter pb-4">
          <UiSkeleton :lines="3" />
        </div>

        <div v-else-if="data.lessons.length" class="divide-y divide-line border-t border-line">
          <LessonItem
            v-for="lesson in data.lessons"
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
          title="Aucun cours aujourd'hui"
          description="Rien n'est planifié pour la journée."
        />
      </UiCard>

      <UiCard title="Derniers comptes rendus" flush>
        <div v-if="loading" class="gutter pb-4">
          <UiSkeleton :lines="2" />
        </div>

        <ul
          v-else-if="data.recent_reports.length"
          class="divide-y divide-line border-t border-line"
        >
          <li
            v-for="lesson in data.recent_reports"
            :key="lesson.id"
            class="gutter py-3.5"
          >
            <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
              <RouterLink
                v-if="lesson.student"
                :to="`/eleves/${lesson.student.id}`"
                class="text-sm font-medium hover:text-accent"
              >
                {{ fullName(lesson.student) }}
              </RouterLink>
              <span class="text-[0.6875rem] text-ink-faint">
                {{ formatRelative(lesson.starts_at) }}
              </span>
            </div>
            <p class="mt-1.5 line-clamp-2 text-[0.8125rem] leading-relaxed text-ink-muted">
              {{ lesson.notes }}
            </p>
          </li>
        </ul>

        <UiEmpty
          v-else
          :icon="NotebookPen"
          title="Pas encore de compte rendu"
          description="Les notes prises après un cours apparaîtront ici."
        />
      </UiCard>
    </div>

    <LessonReportModal v-model:lesson="reported" @saved="load" />
  </div>
</template>
