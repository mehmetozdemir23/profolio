<script setup>
import { RouterLink } from "vue-router";
import { Ban, Check, NotebookPen, RefreshCw } from "@lucide/vue";
import LessonStatusBadge from "@/components/LessonStatusBadge.vue";
import { formatDuration, formatSlot, formatTime, fullName } from "@/lib/format";
import { isOpen } from "@/lib/lessons";

defineProps({
  lesson: { type: Object, required: true },
  /** Masqué sur la fiche élève, où le nom serait répété à chaque ligne. */
  showStudent: { type: Boolean, default: true },
  actions: { type: Boolean, default: true },
});

defineEmits(["complete", "cancel", "renew", "report"]);

const iconButton =
  "rounded-md p-1.5 text-ink-faint transition-colors duration-150 hover:bg-sunken hover:text-ink";
</script>

<template>
  <!-- La ligne sert en pleine page et dans le panneau de 21rem du calendrier :
       elle se replie sur sa largeur, d'où les `@md:` plutôt que des `sm:`. -->
  <div
    class="@container group transition-colors duration-150 hover:bg-sunken/50"
  >
    <div
      class="gutter flex flex-wrap items-start gap-x-4 gap-y-2 py-3.5 @md:flex-nowrap"
    >
      <div class="w-16 shrink-0 pt-0.5 @md:w-20">
        <p class="tabular text-sm font-medium">
          {{ formatTime(lesson.starts_at) }}
        </p>
        <p class="tabular mt-0.5 text-[0.6875rem] text-ink-faint">
          {{ formatDuration(lesson.starts_at, lesson.ends_at) }}
        </p>
      </div>

      <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
          <RouterLink
            v-if="showStudent && lesson.student"
            :to="`/eleves/${lesson.student.id}`"
            class="text-sm font-medium hover:text-accent"
          >
            {{ fullName(lesson.student) }}
          </RouterLink>
          <span v-else class="tabular text-sm font-medium">
            {{ formatSlot(lesson.starts_at, lesson.ends_at) }}
          </span>
          <LessonStatusBadge :status="lesson.status" />
        </div>

        <p
          v-if="showStudent && lesson.student"
          class="mt-0.5 text-[0.8125rem] text-ink-muted"
        >
          {{ lesson.student.subject }} · {{ lesson.student.grade }}
        </p>

        <p
          v-if="lesson.notes"
          class="mt-2 border-l-2 border-line pl-3 text-[0.8125rem] leading-relaxed text-ink-muted"
        >
          {{ lesson.notes }}
        </p>
      </div>

      <!-- Repliées, les actions restent visibles : il n'y a pas de survol au
           doigt. Le retrait vaut la colonne horaire plus la gouttière. -->
      <div
        v-if="actions"
        class="flex basis-full items-center gap-0.5 pl-20 @md:basis-auto @md:shrink-0 @md:pl-0 @md:opacity-0 @md:group-focus-within:opacity-100 @md:group-hover:opacity-100"
      >
        <button
          type="button"
          :class="iconButton"
          title="Compte rendu"
          @click="$emit('report', lesson)"
        >
          <NotebookPen class="size-4" />
        </button>
        <template v-if="isOpen(lesson)">
          <button
            type="button"
            :class="iconButton"
            title="Marquer comme terminé"
            @click="$emit('complete', lesson)"
          >
            <Check class="size-4" />
          </button>
          <button
            type="button"
            :class="iconButton"
            title="Annuler le cours"
            @click="$emit('cancel', lesson)"
          >
            <Ban class="size-4" />
          </button>
        </template>
        <button
          type="button"
          :class="iconButton"
          title="Reconduire la semaine suivante"
          @click="$emit('renew', lesson)"
        >
          <RefreshCw class="size-4" />
        </button>
      </div>
    </div>
  </div>
</template>
