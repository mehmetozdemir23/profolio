import { reactive, readonly } from "vue";
import { api, ApiError } from "@/lib/api";

const state = reactive({ user: null });

export const auth = readonly(state);

/** Vérifie la session existante — appelé une fois avant le montage du routeur. */
export async function restoreSession() {
  try {
    state.user = await api.get("/user");
  } catch (error) {
    if (!(error instanceof ApiError) || !error.isUnauthenticated) {
      throw error;
    }

    state.user = null;
  }
}

export async function login(credentials) {
  state.user = await api.post("/login", credentials);
}

export async function logout() {
  try {
    await api.post("/logout");
  } finally {
    state.user = null;
  }
}

/** Purge l'état local quand l'API répond 401 en cours de navigation. */
export function clearSession() {
  state.user = null;
}
