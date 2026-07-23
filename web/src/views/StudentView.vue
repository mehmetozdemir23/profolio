<script setup>
import { computed, onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { ArrowLeft, CalendarPlus, CalendarX, Pencil, Trash2 } from "@lucide/vue";
import LessonFormModal from "@/components/LessonFormModal.vue";
import LessonGroups from "@/components/LessonGroups.vue";
import LessonReportModal from "@/components/LessonReportModal.vue";
import StudentFormModal from "@/components/StudentFormModal.vue";
import UiAvatar from "@/components/ui/UiAvatar.vue";
import UiBadge from "@/components/ui/UiBadge.vue";
import UiButton from "@/components/ui/UiButton.vue";
import UiCard from "@/components/ui/UiCard.vue";
import UiConfirm from "@/components/ui/UiConfirm.vue";
import UiEmpty from "@/components/ui/UiEmpty.vue";
import UiSkeleton from "@/components/ui/UiSkeleton.vue";
import { useLessonActions } from "@/composables/useLessonActions";
import { api } from "@/lib/api";
import { fullName, isPast } from "@/lib/format";
import { notify } from "@/stores/toast";

const route = useRoute();
const router = useRouter();

const student = ref(null);
const lessons = ref([]);
const loading = ref(true);
const missing = ref(false);

const editing = ref(false);
const planning = ref(false);
const confirming = ref(false);
const deleting = ref(false);

const path = `/students/${route.params.id}`;

async function load() {
  try {
    [student.value, lessons.value] = await Promise.all([
      api.get(path),
      api.get(`${path}/lessons`),
    ]);
  } catch (error) {
    missing.value = true;
    notify.error(error.message);
  } finally {
    loading.value = false;
  }
}

const { reported, complete, cancel, renew, report } = useLessonActions(load);

// L'API renvoie du plus récent au plus ancien : l'agenda se relit à l'endroit.
const upcoming = computed(() =>
  lessons.value.filter((lesson) => !isPast(lesson.starts_at)).reverse(),
);

const history = computed(() =>
  lessons.value.filter((lesson) => isPast(lesson.starts_at)),
);

onMounted(load);

async function destroy() {
  deleting.value = true;

  try {
    await api.delete(path);
    notify.success(`${fullName(student.value)} a été supprimé.`);
    await router.push("/eleves");
  } catch (error) {
    notify.error(error.message);
    deleting.value = false;
    confirming.value = false;
  }
}
</script>

<template>
  <div>
    <RouterLink
      to="/eleves"
      class="mb-4 inline-flex items-center gap-1.5 text-[0.8125rem] text-ink-muted transition-colors hover:text-ink"
    >
      <ArrowLeft class="size-3.5" />
      Élèves
    </RouterLink>

    <UiCard v-if="loading">
      <UiSkeleton :lines="3" />
    </UiCard>

    <UiEmpty
      v-else-if="missing"
      :icon="CalendarX"
      title="Élève introuvable"
      description="Cette fiche n'existe plus ou ne vous appartient pas."
    >
      <UiButton to="/eleves" size="sm">Retour à la liste</UiButton>
    </UiEmpty>

    <template v-else>
      <header
        class="mb-6 flex flex-wrap items-start justify-between gap-4 sm:mb-8"
      >
        <div class="flex items-center gap-4">
          <UiAvatar :person="student" size="lg" />
          <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-[1.75rem]">
              {{ fullName(student) }}
            </h1>
            <div class="mt-2 flex flex-wrap items-center gap-1.5">
              <UiBadge>{{ student.subject }}</UiBadge>
              <UiBadge>{{ student.grade }}</UiBadge>
            </div>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <UiButton size="icon" aria-label="Modifier" @click="editing = true">
            <Pencil class="size-4" />
          </UiButton>
          <UiButton
            size="icon"
            variant="danger"
            aria-label="Supprimer"
            @click="confirming = true"
          >
            <Trash2 class="size-4" />
          </UiButton>
          <UiButton variant="primary" @click="planning = true">
            <template #icon><CalendarPlus class="size-4" /></template>
            Planifier
          </UiButton>
        </div>
      </header>

      <div class="space-y-6">
        <UiCard title="À venir" flush>
          <LessonGroups
            v-if="upcoming.length"
            :lessons="upcoming"
            :show-student="false"
            @complete="complete"
            @cancel="cancel"
            @renew="renew"
            @report="report"
          />

          <UiEmpty
            v-else
            :icon="CalendarX"
            title="Aucun cours planifié"
            description="Réservez le prochain créneau de cet élève."
          >
            <UiButton size="sm" @click="planning = true">
              <template #icon><CalendarPlus class="size-4" /></template>
              Planifier un cours
            </UiButton>
          </UiEmpty>
        </UiCard>

        <UiCard v-if="history.length" title="Historique" flush>
          <LessonGroups
            :lessons="history"
            :show-student="false"
            @complete="complete"
            @cancel="cancel"
            @renew="renew"
            @report="report"
          />
        </UiCard>
      </div>

      <StudentFormModal
        v-model:open="editing"
        :student="student"
        @saved="load"
      />
      <LessonFormModal
        v-model:open="planning"
        :student="student"
        @saved="load"
      />
      <LessonReportModal v-model:lesson="reported" @saved="load" />
      <UiConfirm
        v-model:open="confirming"
        title="Supprimer cet élève ?"
        :description="`Les cours et devoirs de ${fullName(student)} seront supprimés avec la fiche. Cette action est définitive.`"
        confirm-label="Supprimer"
        :loading="deleting"
        @confirm="destroy"
      />
    </template>
  </div>
</template>
