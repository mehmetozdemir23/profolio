<script setup>
import { computed, reactive, ref, watch } from "vue";
import UiButton from "@/components/ui/UiButton.vue";
import UiField from "@/components/ui/UiField.vue";
import UiInput from "@/components/ui/UiInput.vue";
import UiModal from "@/components/ui/UiModal.vue";
import UiSelect from "@/components/ui/UiSelect.vue";
import { useGrades } from "@/composables/useGrades";
import { api, ApiError } from "@/lib/api";
import { notify } from "@/stores/toast";

const props = defineProps({
  /** `null` pour une création. */
  student: { type: Object, default: null },
});

const emit = defineEmits(["saved"]);

const open = defineModel("open", { type: Boolean, default: false });

const { grades } = useGrades();

const form = reactive({
  first_name: "",
  last_name: "",
  subject: "",
  grade_id: null,
});
const errors = ref({});
const saving = ref(false);

const editing = computed(() => Boolean(props.student));

const gradeOptions = computed(() =>
  grades.value.map((grade) => ({ value: grade.id, label: grade.name })),
);

// Le niveau arrive de l'API sous forme de libellé : on retrouve son identifiant.
watch([open, grades], ([isOpen]) => {
  if (!isOpen) return;

  errors.value = {};
  Object.assign(form, {
    first_name: props.student?.first_name ?? "",
    last_name: props.student?.last_name ?? "",
    subject: props.student?.subject ?? "",
    grade_id:
      grades.value.find((grade) => grade.name === props.student?.grade)?.id ??
      null,
  });
});

async function save() {
  saving.value = true;
  errors.value = {};

  try {
    const saved = editing.value
      ? await api.patch(`/students/${props.student.id}`, { ...form })
      : await api.post("/students", { ...form });

    notify.success(
      editing.value ? "Élève mis à jour." : `${saved.first_name} a été ajouté.`,
    );
    open.value = false;
    emit("saved", saved);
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
    :title="editing ? 'Modifier l\'élève' : 'Nouvel élève'"
    :description="
      editing ? null : 'Ajoutez un élève pour commencer à planifier ses cours.'
    "
  >
    <form id="student-form" class="space-y-4" @submit.prevent="save">
      <div class="grid gap-4 sm:grid-cols-2">
        <UiField
          v-slot="{ id, invalid }"
          label="Prénom"
          :error="errors.first_name?.[0]"
        >
          <UiInput :id="id" v-model="form.first_name" :invalid="invalid" required />
        </UiField>

        <UiField v-slot="{ id, invalid }" label="Nom" :error="errors.last_name?.[0]">
          <UiInput :id="id" v-model="form.last_name" :invalid="invalid" required />
        </UiField>
      </div>

      <UiField
        v-slot="{ id, invalid }"
        label="Matière"
        :error="errors.subject?.[0]"
        hint="Mathématiques, Physique-chimie…"
      >
        <UiInput :id="id" v-model="form.subject" :invalid="invalid" required />
      </UiField>

      <UiField v-slot="{ id, invalid }" label="Niveau" :error="errors.grade_id?.[0]">
        <UiSelect
          :id="id"
          v-model="form.grade_id"
          :invalid="invalid"
          :options="gradeOptions"
          placeholder="Choisir un niveau"
          required
        />
      </UiField>
    </form>

    <template #footer>
      <UiButton size="sm" @click="open = false">Annuler</UiButton>
      <UiButton
        type="submit"
        form="student-form"
        variant="primary"
        size="sm"
        :loading="saving"
      >
        {{ editing ? "Enregistrer" : "Ajouter l'élève" }}
      </UiButton>
    </template>
  </UiModal>
</template>
