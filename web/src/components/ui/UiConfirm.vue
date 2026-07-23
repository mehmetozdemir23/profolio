<script setup>
import UiButton from "./UiButton.vue";
import UiModal from "./UiModal.vue";

defineProps({
  title: { type: String, required: true },
  description: { type: String, default: null },
  confirmLabel: { type: String, default: "Confirmer" },
  loading: Boolean,
});

/** Le parent exécute l'action puis referme la modale. */
defineEmits(["confirm"]);

const open = defineModel("open", { type: Boolean, default: false });
</script>

<template>
  <UiModal v-model:open="open" :title="title">
    <p class="text-[0.8125rem] leading-relaxed text-ink-muted">
      {{ description }}
    </p>

    <template #footer>
      <UiButton size="sm" :disabled="loading" @click="open = false">
        Annuler
      </UiButton>
      <UiButton
        variant="danger"
        size="sm"
        :loading="loading"
        data-autofocus
        @click="$emit('confirm')"
      >
        {{ confirmLabel }}
      </UiButton>
    </template>
  </UiModal>
</template>
