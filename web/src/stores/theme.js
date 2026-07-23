import { ref, watchEffect } from "vue";

const STORAGE_KEY = "Profolio:theme";

const stored = localStorage.getItem(STORAGE_KEY);
const prefersDark = window.matchMedia("(prefers-color-scheme: dark)");

export const theme = ref(stored ?? (prefersDark.matches ? "dark" : "light"));

watchEffect(() => {
  document.documentElement.classList.toggle("dark", theme.value === "dark");
});

// Tant que l'utilisateur n'a rien choisi, on suit le réglage du système.
prefersDark.addEventListener("change", (event) => {
  if (!localStorage.getItem(STORAGE_KEY)) {
    theme.value = event.matches ? "dark" : "light";
  }
});

export function toggleTheme() {
  theme.value = theme.value === "dark" ? "light" : "dark";
  localStorage.setItem(STORAGE_KEY, theme.value);
}
