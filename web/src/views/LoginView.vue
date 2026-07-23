<script setup>
import { reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import UiButton from "@/components/ui/UiButton.vue";
import UiField from "@/components/ui/UiField.vue";
import UiInput from "@/components/ui/UiInput.vue";
import { ApiError } from "@/lib/api";
import { login } from "@/stores/auth";

const route = useRoute();
const router = useRouter();

const form = reactive({ email: "", password: "", remember: true });
const errors = ref({});
const message = ref(null);
const submitting = ref(false);

async function submit() {
  submitting.value = true;
  errors.value = {};
  message.value = null;

  try {
    await login({ ...form });
    await router.push(route.query.suivant ?? { name: "dashboard" });
  } catch (error) {
    if (error instanceof ApiError && error.isValidation) {
      errors.value = error.errors;
    } else {
      message.value =
        error instanceof ApiError
          ? error.message
          : "Le serveur est injoignable.";
    }
  } finally {
    submitting.value = false;
  }
}
</script>

<template>
  <div class="flex min-h-dvh items-center justify-center px-4 py-12">
    <div class="w-full max-w-sm">
      <div class="mb-8 flex flex-col items-center text-center">
        <span
          class="mb-4 flex size-10 items-center justify-center rounded-lg bg-ink text-sm font-bold text-ink-inverse"
        >
          P
        </span>
        <h1 class="text-xl font-semibold tracking-tight">Profolio</h1>
        <p class="mt-1 text-sm text-ink-muted">
          Le carnet de bord de vos cours particuliers.
        </p>
      </div>

      <form
        class="surface-card shadow-card space-y-4 p-5"
        @submit.prevent="submit"
      >
        <p
          v-if="message"
          class="rounded-md border border-danger-line bg-danger-soft px-3 py-2 text-[0.8125rem] text-danger"
          role="alert"
        >
          {{ message }}
        </p>

        <UiField
          v-slot="{ id, invalid }"
          label="Adresse e-mail"
          :error="errors.email?.[0]"
        >
          <UiInput
            :id="id"
            v-model="form.email"
            :invalid="invalid"
            type="email"
            autocomplete="email"
            required
          />
        </UiField>

        <UiField
          v-slot="{ id, invalid }"
          label="Mot de passe"
          :error="errors.password?.[0]"
        >
          <UiInput
            :id="id"
            v-model="form.password"
            :invalid="invalid"
            type="password"
            autocomplete="current-password"
            required
          />
        </UiField>

        <label class="flex items-center gap-2 text-[0.8125rem] text-ink-muted">
          <input
            v-model="form.remember"
            type="checkbox"
            class="size-3.5 rounded-sm border-line-strong accent-ink"
          />
          Rester connecté
        </label>

        <UiButton type="submit" variant="primary" block :loading="submitting">
          Se connecter
        </UiButton>
      </form>

      <p class="mt-6 text-center text-[0.75rem] text-ink-faint">
        Démonstration —
        <span class="tabular">test@example.com</span> ·
        <span class="tabular">password</span>
      </p>
    </div>
  </div>
</template>
