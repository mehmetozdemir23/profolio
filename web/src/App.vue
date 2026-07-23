<script setup>
import { onMounted, onUnmounted } from "vue";
import { RouterView, useRoute, useRouter } from "vue-router";
import UiToaster from "@/components/ui/UiToaster.vue";
import { auth, clearSession } from "@/stores/auth";

const route = useRoute();
const router = useRouter();

function onExpired() {
  if (!auth.user) return;

  clearSession();
  router.push({ name: "login", query: { suivant: route.fullPath } });
}

onMounted(() => window.addEventListener("api:unauthenticated", onExpired));
onUnmounted(() => window.removeEventListener("api:unauthenticated", onExpired));
</script>

<template>
  <RouterView />

  <UiToaster />
</template>
