<script setup>
import { nextTick, ref, watch } from "vue";
import { X } from "@lucide/vue";

defineProps({
  title: { type: String, required: true },
  description: { type: String, default: null },
});

const open = defineModel("open", { type: Boolean, default: false });

const panel = ref(null);

function close() {
  open.value = false;
}

watch(open, async (isOpen) => {
  document.body.style.overflow = isOpen ? "hidden" : "";

  if (!isOpen) return;

  await nextTick();
  // Le premier champ prend le focus ; à défaut, le panneau lui-même.
  const target = panel.value?.querySelector(
    "input, textarea, select, [data-autofocus]",
  );
  (target ?? panel.value)?.focus();
});
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-150 ease-out"
      leave-active-class="transition-opacity duration-150 ease-out"
      enter-from-class="opacity-0"
      leave-to-class="opacity-0"
    >
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-ink/7 p-0 backdrop-blur-[2px] sm:items-center sm:p-6"
        @click.self="close"
        @keydown.esc="close"
      >
        <Transition
          appear
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="opacity-0 translate-y-3 sm:scale-[0.98] sm:translate-y-0"
        >
          <div
            ref="panel"
            role="dialog"
            aria-modal="true"
            tabindex="-1"
            class="@container surface-card shadow-pop w-full max-w-lg rounded-b-none focus:outline-none sm:rounded-b-xl"
          >
            <header class="gutter flex items-start justify-between gap-4 pt-5">
              <div>
                <h2 class="text-base font-semibold tracking-tight">
                  {{ title }}
                </h2>
                <p
                  v-if="description"
                  class="mt-1 text-[0.8125rem] text-ink-muted"
                >
                  {{ description }}
                </p>
              </div>
              <button
                type="button"
                class="-mt-1 -mr-1 rounded-md p-1.5 text-ink-faint transition-colors hover:bg-sunken hover:text-ink"
                aria-label="Fermer"
                @click="close"
              >
                <X class="size-4" />
              </button>
            </header>

            <div class="gutter py-5">
              <slot />
            </div>

            <footer
              v-if="$slots.footer"
              class="gutter flex min-h-14 items-center justify-end gap-2 border-t border-line bg-sunken/60 py-3"
            >
              <slot name="footer" />
            </footer>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
