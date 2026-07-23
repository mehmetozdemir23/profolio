import { ref } from "vue";
import { api } from "@/lib/api";
import { notify } from "@/stores/toast";

/** Actions communes aux listes de cours ; `refresh` suit chaque mutation réussie. */
export function useLessonActions(refresh) {
  const reported = ref(null);

  async function run(promise, message) {
    try {
      await promise;
      notify.success(message);
      await refresh();
    } catch (error) {
      notify.error(error.message);
    }
  }

  return {
    /** Cours dont le compte rendu est ouvert dans la modale. */
    reported,

    complete: (lesson) =>
      run(
        api.patch(`/lessons/${lesson.id}`, { status: "completed" }),
        "Cours marqué comme terminé.",
      ),

    cancel: (lesson) =>
      run(
        api.patch(`/lessons/${lesson.id}`, { status: "cancelled" }),
        "Cours annulé.",
      ),

    renew: (lesson) =>
      run(
        api.post(`/lessons/${lesson.id}/renew`),
        "Cours reconduit la semaine suivante.",
      ),

    report: (lesson) => {
      reported.value = lesson;
    },
  };
}
