<script setup>
import { ref } from "vue";
import { RouterLink, RouterView, useRoute, useRouter } from "vue-router";
import {
  CalendarDays,
  LayoutDashboard,
  LogOut,
  Moon,
  Sun,
  Users,
} from "@lucide/vue";
import UiAvatar from "@/components/ui/UiAvatar.vue";
import { auth, logout } from "@/stores/auth";
import { theme, toggleTheme } from "@/stores/theme";
import { notify } from "@/stores/toast";
import { fullName } from "@/lib/format";

const route = useRoute();
const router = useRouter();
const signingOut = ref(false);

const NAV = [
  { to: "/", label: "Tableau de bord", icon: LayoutDashboard },
  { to: "/eleves", label: "Élèves", icon: Users },
  { to: "/cours", label: "Cours", icon: CalendarDays },
];

const linkClass =
  "flex items-center gap-2.5 rounded-md px-2.5 py-2 text-[0.8125rem] font-medium text-ink-muted transition-colors duration-150 ease-out hover:bg-sunken hover:text-ink";
const activeClass = "bg-surface text-ink border border-line shadow-card";

async function signOut() {
  signingOut.value = true;

  try {
    await logout();
    await router.push("/connexion");
  } catch {
    notify.error("La déconnexion a échoué.");
  } finally {
    signingOut.value = false;
  }
}
</script>

<template>
  <div class="min-h-dvh lg:grid lg:grid-cols-[15rem_1fr]">
    <aside
      class="sticky top-0 z-30 border-b border-line bg-canvas/85 backdrop-blur-md lg:h-dvh lg:border-r lg:border-b-0 lg:backdrop-blur-none"
    >
      <!-- Le rail se retire du rembourrage de ses liens (10px) : logo, icônes
           et identité tombent sur la verticale du contenu de la page. -->
      <div class="flex h-full flex-col gap-1 px-1.5 py-3 sm:px-3.5 lg:py-5">
        <div class="flex items-center justify-between gap-3">
          <RouterLink
            to="/"
            class="flex items-center gap-2.5 rounded-md px-2.5 py-1 lg:mb-1"
          >
            <span
              class="flex size-7 items-center justify-center rounded-md bg-ink text-[0.6875rem] font-bold text-ink-inverse"
            >
              P
            </span>
            <span class="text-sm font-semibold tracking-tight">Profolio</span>
          </RouterLink>

          <div class="flex items-center gap-0.5 lg:hidden">
            <button
              type="button"
              class="rounded-md p-2 text-ink-faint transition-colors hover:bg-sunken hover:text-ink"
              :aria-label="theme === 'dark' ? 'Thème clair' : 'Thème sombre'"
              @click="toggleTheme"
            >
              <component :is="theme === 'dark' ? Sun : Moon" class="size-4" />
            </button>
            <button
              type="button"
              class="rounded-md p-2 text-ink-faint transition-colors hover:bg-sunken hover:text-ink"
              :disabled="signingOut"
              aria-label="Se déconnecter"
              @click="signOut"
            >
              <LogOut class="size-4" />
            </button>
          </div>
        </div>

        <nav
          class="flex gap-1 overflow-x-auto lg:mt-4 lg:flex-col lg:overflow-visible"
        >
          <RouterLink
            v-for="item in NAV"
            :key="item.to"
            :to="item.to"
            :class="linkClass"
            :active-class="item.to === '/' ? '' : activeClass"
            :exact-active-class="activeClass"
          >
            <component :is="item.icon" class="size-4 shrink-0" />
            {{ item.label }}
          </RouterLink>
        </nav>

        <div class="mt-auto hidden border-t border-line pt-3 lg:block">
          <!-- La session est vidée avant que la redirection n'aboutisse : le
               rail survit un rendu sans utilisateur. -->
          <div v-if="auth.user" class="flex items-center gap-2.5 px-2.5">
            <UiAvatar :person="auth.user" size="sm" />
            <div class="min-w-0 flex-1">
              <p class="truncate text-[0.8125rem] font-medium">
                {{ fullName(auth.user) }}
              </p>
              <p class="truncate text-[0.6875rem] text-ink-faint">
                {{ auth.user?.email }}
              </p>
            </div>
          </div>

          <div class="mt-2 flex gap-1">
            <button
              type="button"
              :class="[linkClass, 'flex-1']"
              @click="toggleTheme"
            >
              <component :is="theme === 'dark' ? Sun : Moon" class="size-4" />
              {{ theme === "dark" ? "Clair" : "Sombre" }}
            </button>
            <button
              type="button"
              :class="linkClass"
              :disabled="signingOut"
              aria-label="Se déconnecter"
              @click="signOut"
            >
              <LogOut class="size-4" />
            </button>
          </div>
        </div>
      </div>
    </aside>

    <!-- Aligné à gauche sous le rail : une colonne centrée s'en décollerait. -->
    <main class="min-w-0">
      <div class="w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
        <RouterView v-slot="{ Component }">
          <Transition
            mode="out-in"
            enter-active-class="transition duration-200 ease-out"
            leave-active-class="transition duration-100 ease-out"
            enter-from-class="opacity-0 translate-y-1"
            leave-to-class="opacity-0"
          >
            <component :is="Component" :key="route.fullPath" />
          </Transition>
        </RouterView>
      </div>
    </main>
  </div>
</template>
