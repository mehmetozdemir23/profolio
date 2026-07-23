<script setup>
import { reactive, ref, watch } from "vue";
import UiButton from "@/components/ui/UiButton.vue";
import UiField from "@/components/ui/UiField.vue";
import UiInput from "@/components/ui/UiInput.vue";
import UiModal from "@/components/ui/UiModal.vue";
import UiSelect from "@/components/ui/UiSelect.vue";
import UiTextarea from "@/components/ui/UiTextarea.vue";
import { api, ApiError } from "@/lib/api";
import { addMinutesToInput, fromDateTimeInput } from "@/lib/format";
import { notify } from "@/stores/toast";

const props = defineProps({
  student: { type: Object, required: true },
});

const emit = defineEmits(["saved"]);

const open = defineModel("open", { type: Boolean, default: false });

const DURATIONS = [
  { value: 60, label: "1 h" },
  { value: 90, label: "1 h 30" },
  { value: 120, label: "2 h" },
];

/** Demain, 17 h — le créneau le plus probable pour un cours du soir. */
function defaultSlot() {
  const tomorrow = new Date(Date.now() + 86_400_000);

  return `${tomorrow.toISOString().slice(0, 10)}T17:00`;
}

const form = reactive({ starts_at: defaultSlot(), duration: 60, notes: "" });
const errors = ref({});
const saving = ref(false);

watch(open, (isOpen) => {
  if (!isOpen) return;

  errors.value = {};
  Object.assign(form, { starts_at: defaultSlot(), duration: 60, notes: "" });
});

async function save() {
  saving.value = true;
  errors.value = {};

  try {
    await api.post(`/students/${props.student.id}/lessons`, {
      starts_at: fromDateTimeInput(form.starts_at),
      ends_at: fromDateTimeInput(addMinutesToInput(form.starts_at, form.duration)),
      notes: form.notes.trim() || null,
    });

    notify.success("Cours planifié.");
    open.value = false;
    emit("saved");
  } catch (error) {
    if (error instanceof ApiError && error.isValidation) {
      errors.value = error.errors;
    } else {
      notify.error(error.message);
    }
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <UiModal
    v-model:open="open"
    title="Planifier un cours"
    :description="`${student.first_name} — ${student.subject}`"
  >
    <form id="lesson-form" class="space-y-4" @submit.prevent="save">
      <div class="grid gap-4 sm:grid-cols-[1fr_auto]">
        <UiField
          v-slot="{ id, invalid }"
          label="Début"
          :error="errors.starts_at?.[0]"
        >
          <UiInput
            :id="id"
            v-model="form.starts_at"
            :invalid="invalid"
            type="datetime-local"
            required
          />
        </UiField>

        <UiField v-slot="{ id }" label="Durée" :error="errors.ends_at?.[0]">
          <UiSelect :id="id" v-model="form.duration" :options="DURATIONS" />
        </UiField>
      </div>

      <UiField
        v-slot="{ id, invalid }"
        label="Notes"
        :error="errors.notes?.[0]"
        hint="Facultatif — le programme prévu, par exemple."
      >
        <UiTextarea :id="id" v-model="form.notes" :invalid="invalid" :rows="3" />
      </UiField>
    </form>

    <template #footer>
      <UiButton size="sm" @click="open = false">Annuler</UiButton>
      <UiButton
        type="submit"
        form="lesson-form"
        variant="primary"
        size="sm"
        :loading="saving"
      >
        Planifier
      </UiButton>
    </template>
  </UiModal>
</template>
