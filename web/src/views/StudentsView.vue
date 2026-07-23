<script setup>
import { onMounted, ref, watch } from "vue";
import { ChevronRight, Plus, Search, Users } from "@lucide/vue";
import PageHeader from "@/components/PageHeader.vue";
import StudentFormModal from "@/components/StudentFormModal.vue";
import UiAvatar from "@/components/ui/UiAvatar.vue";
import UiButton from "@/components/ui/UiButton.vue";
import UiCard from "@/components/ui/UiCard.vue";
import UiEmpty from "@/components/ui/UiEmpty.vue";
import UiInput from "@/components/ui/UiInput.vue";
import UiSkeleton from "@/components/ui/UiSkeleton.vue";
import { api } from "@/lib/api";
import { fullName } from "@/lib/format";
import { notify } from "@/stores/toast";

const students = ref([]);
const search = ref("");
const loading = ref(true);
const creating = ref(false);

async function load() {
  try {
    students.value = await api.get("/students", { search: search.value });
  } catch (error) {
    notify.error(error.message);
  } finally {
    loading.value = false;
  }
}

// La recherche part au serveur, mais seulement quand la frappe s'arrête.
let debounce;
watch(search, () => {
  clearTimeout(debounce);
  debounce = setTimeout(load, 250);
});

onMounted(load);
</script>

<template>
  <div>
    <PageHeader
      eyebrow="Suivi"
      title="Élèves"
      description="Chaque élève, sa matière et son niveau."
    >
      <template #action>
        <UiButton variant="primary" @click="creating = true">
          <template #icon><Plus class="size-4" /></template>
          Nouvel élève
        </UiButton>
      </template>
    </PageHeader>

    <div class="relative mb-4">
      <Search
        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-faint"
      />
      <UiInput
        v-model="search"
        type="search"
        class="pl-9"
        placeholder="Rechercher un élève…"
        aria-label="Rechercher un élève"
      />
    </div>

    <UiCard flush>
      <div v-if="loading" class="gutter py-4">
        <UiSkeleton :lines="4" />
      </div>

      <ul v-else-if="students.length" class="divide-y divide-line">
        <li v-for="student in students" :key="student.id">
          <RouterLink
            :to="`/eleves/${student.id}`"
            class="gutter flex items-center gap-3 py-3.5 transition-colors duration-150 hover:bg-sunken/60"
          >
            <UiAvatar :person="student" />
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-medium">{{ fullName(student) }}</p>
              <p class="truncate text-[0.8125rem] text-ink-muted">
                {{ student.subject }} · {{ student.grade }}
              </p>
            </div>
            <ChevronRight class="size-4 shrink-0 text-ink-faint" />
          </RouterLink>
        </li>
      </ul>

      <UiEmpty
        v-else-if="search"
        :icon="Search"
        title="Aucun résultat"
        :description="`Rien ne correspond à « ${search} ».`"
      />

      <UiEmpty
        v-else
        :icon="Users"
        title="Aucun élève pour l'instant"
        description="Ajoutez un premier élève pour commencer à planifier des cours."
      >
        <UiButton variant="primary" size="sm" @click="creating = true">
          <template #icon><Plus class="size-4" /></template>
          Nouvel élève
        </UiButton>
      </UiEmpty>
    </UiCard>

    <StudentFormModal v-model:open="creating" @saved="load" />
  </div>
</template>
