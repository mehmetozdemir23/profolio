<script setup>
import { Inbox } from "@lucide/vue";
import UiButton from "@/components/ui/UiButton.vue";
import UiEmpty from "@/components/ui/UiEmpty.vue";
</script>

<template>
  <div class="flex min-h-[60dvh] items-center justify-center">
    <UiEmpty
      :icon="Inbox"
      title="Page introuvable"
      description="Le lien que vous avez suivi ne mène nulle part."
    >
      <UiButton to="/" variant="primary" size="sm">Tableau de bord</UiButton>
    </UiEmpty>
  </div>
</template>
