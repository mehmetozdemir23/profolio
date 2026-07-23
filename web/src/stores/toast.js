import { reactive, readonly } from "vue";

const state = reactive({ items: [] });

export const toasts = readonly(state);

let nextId = 0;

function push(tone, message) {
  const id = nextId++;

  state.items.push({ id, tone, message });
  setTimeout(() => dismiss(id), 4500);
}

export function dismiss(id) {
  const index = state.items.findIndex((item) => item.id === id);

  if (index !== -1) {
    state.items.splice(index, 1);
  }
}

export const notify = {
  success: (message) => push("success", message),
  error: (message) => push("error", message),
};
