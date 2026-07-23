import { fileURLToPath, URL } from "node:url";

import { defineConfig, loadEnv } from "vite";
import vue from "@vitejs/plugin-vue";
import vueDevTools from "vite-plugin-vue-devtools";
import tailwindcss from "@tailwindcss/vite";

// https://vite.dev/config/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), "");
  // L'API passe par un proxy : le SPA et Laravel partagent la même origine,
  // donc les cookies de session Sanctum restent SameSite.
  const target = env.VITE_API_URL ?? "http://localhost:8000";

  return {
    plugins: [vue(), vueDevTools(), tailwindcss()],
    resolve: {
      alias: {
        "@": fileURLToPath(new URL("./src", import.meta.url)),
      },
    },
    server: {
      // Port figé : Sanctum n'accepte comme « stateful » que les origines
      // listées dans SANCTUM_STATEFUL_DOMAINS. Un repli sur 5174 ferait
      // échouer la connexion avec une 500 difficile à diagnostiquer.
      port: 5173,
      strictPort: true,
      proxy: {
        "/api": { target, changeOrigin: true },
        "/sanctum": { target, changeOrigin: true },
      },
    },
  };
});
