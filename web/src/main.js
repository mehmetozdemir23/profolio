import "@fontsource-variable/inter";

import { createApp } from "vue";
import App from "./App.vue";
import router from "./router";
import { restoreSession } from "./stores/auth";
import "./main.css";

// La session est résolue avant le montage : les gardes du routeur savent
// dès la première navigation si l'utilisateur est connecté.
restoreSession().finally(() => {
  createApp(App).use(router).mount("#app");
});
