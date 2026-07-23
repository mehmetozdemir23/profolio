import { createRouter, createWebHistory } from "vue-router";
import AppShell from "@/components/AppShell.vue";
import { auth } from "@/stores/auth";

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior: (to, from, saved) => saved ?? { top: 0 },
  routes: [
    {
      path: "/connexion",
      name: "login",
      component: () => import("@/views/LoginView.vue"),
      meta: { public: true, title: "Connexion" },
    },
    // Le rail est la mise en page des écrans authentifiés : il est déclaré
    // ici, pas déduit de `auth.user` au moment du rendu.
    {
      path: "/",
      component: AppShell,
      children: [
        {
          path: "",
          name: "dashboard",
          component: () => import("@/views/DashboardView.vue"),
          meta: { title: "Tableau de bord" },
        },
        {
          path: "eleves",
          name: "students",
          component: () => import("@/views/StudentsView.vue"),
          meta: { title: "Élèves" },
        },
        {
          path: "eleves/:id",
          name: "student",
          component: () => import("@/views/StudentView.vue"),
          meta: { title: "Élève" },
        },
        {
          path: "cours",
          name: "lessons",
          component: () => import("@/views/LessonsView.vue"),
          meta: { title: "Cours" },
        },
        {
          path: ":pathMatch(.*)*",
          name: "not-found",
          component: () => import("@/views/NotFoundView.vue"),
          meta: { title: "Page introuvable" },
        },
      ],
    },
  ],
});

router.beforeEach((to) => {
  if (!to.meta.public && !auth.user) {
    return { name: "login", query: { suivant: to.fullPath } };
  }

  if (to.meta.public && auth.user) {
    return { name: "dashboard" };
  }

  return true;
});

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · Profolio` : "Profolio";
});

export default router;
