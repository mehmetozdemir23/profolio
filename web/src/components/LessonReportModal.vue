<script setup>
import { computed, ref, watch } from "vue";
import UiButton from "@/components/ui/UiButton.vue";
import UiField from "@/components/ui/UiField.vue";
import UiModal from "@/components/ui/UiModal.vue";
import UiTextarea from "@/components/ui/UiTextarea.vue";
import { api, ApiError } from "@/lib/api";
import { formatDateFull, formatSlot, fullName } from "@/lib/format";
import { notify } from "@/stores/toast";

const emit = defineEmits(["saved"]);

/** La modale est pilotée par la présence d'un cours. */
const lesson = defineModel("lesson", { type: Object, default: null });

const notes = ref("");
const error = ref(null);
const saving = ref(false);

const open = computed({
  get: () => Boolean(lesson.value),
  set: (value) => {
    if (!value) lesson.value = null;
  },
});

const subtitle = computed(() => {
  if (!lesson.value) return null;

  const when = `${formatDateFull(lesson.value.starts_at)}, ${formatSlot(lesson.value.starts_at, lesson.value.ends_at)}`;

  return lesson.value.student
    ? `${fullName(lesson.value.student)} — ${when}`
    : when;
});

watch(lesson, (value) => {
  notes.value = value?.notes ?? "";
  error.value = null;
});

async function save() {
  saving.value = true;
  error.value = null;

  try {
    await api.patch(`/lessons/${lesson.value.id}`, {
      notes: notes.value.trim() || null,
    });
    notify.success("Compte rendu enregistré.");
    lesson.value = null;
    emit("saved");
  } catch (caught) {
    // Seule une erreur de validation a sa place sous le champ.
    if (caught instanceof ApiError && caught.isValidation) {
      error.value = caught.first("notes") ?? caught.message;
    } else {
      notify.error(caught.message);
    }
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <UiModal v-model:open="open" title="Compte rendu" :description="subtitle">
    <form id="report-form" @submit.prevent="save">
      <UiField
        v-slot="{ id, invalid }"
        label="Notes de séance"
        :error="error"
        hint="Ce qui a été vu, ce qui reste à revoir."
      >
        <UiTextarea
          :id="id"
          v-model="notes"
          :invalid="invalid"
          :rows="6"
          placeholder="Révision des limites, exercices 12 à 18. Revoir la continuité."
        />
      </UiField>
    </form>

    <template #footer>
      <UiButton size="sm" @click="open = false">Annuler</UiButton>
      <UiButton
        type="submit"
        form="report-form"
        variant="primary"
        size="sm"
        :loading="saving"
      >
        Enregistrer
      </UiButton>
    </template>
  </UiModal>
</template>
