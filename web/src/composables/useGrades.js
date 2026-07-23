import { ref } from "vue";
import { api } from "@/lib/api";
import { notify } from "@/stores/toast";

const grades = ref([]);
let request = null;

/** Les niveaux scolaires ne bougent pas : on ne les charge qu'une fois. */
export function useGrades() {
  request ??= api
    .get("/grades")
    .then((data) => (grades.value = data))
    .catch((error) => {
      // Oubliée, la requête sera retentée à la prochaine ouverture.
      request = null;
      notify.error(error.message);
    });

  return { grades };
}
