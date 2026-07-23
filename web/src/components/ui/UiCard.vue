<script setup>
defineProps({
  title: { type: String, default: null },
  /** Colle le contenu aux bords — pour les listes à filets pleine largeur. */
  flush: Boolean,
});
</script>

<template>
  <!-- Le contenu se replie sur la largeur de la carte, pas sur celle de la fenêtre. -->
  <section class="@container surface-card shadow-card overflow-hidden">
    <!-- `min-h-14` : deux cartes côte à côte, avec ou sans bouton d'action,
         commencent leur contenu à la même ligne. -->
    <header
      v-if="title || $slots.action"
      class="gutter flex min-h-14 items-center justify-between gap-4 py-3"
    >
      <h2 class="min-w-0 truncate text-sm font-semibold tracking-tight">
        {{ title }}
      </h2>
      <slot name="action" />
    </header>
    <div :class="flush ? '' : ['gutter pb-4', title || $slots.action ? '' : 'pt-4']">
      <slot />
    </div>
  </section>
</template>
