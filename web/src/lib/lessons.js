/** Miroir de `App\LessonStatus`, transitions comprises. */
export const LESSON_STATUS = {
  scheduled: { label: "Planifié", tone: "info" },
  completed: { label: "Terminé", tone: "ok" },
  cancelled: { label: "Annulé", tone: "neutral" },
};

/** Un cours n'est modifiable que tant qu'il est planifié. */
export const isOpen = (lesson) => lesson.status === "scheduled";

export const lessonDay = (lesson) => lesson.starts_at.slice(0, 10);

/**
 * Le calendrier interroge chacune de ses 42 cases : un index, pas 42 balayages.
 *
 * @returns {Map<string, object[]>}
 */
export function indexByDay(lessons) {
  const days = new Map();

  for (const lesson of lessons) {
    const key = lessonDay(lesson);

    if (!days.has(key)) days.set(key, []);

    days.get(key).push(lesson);
  }

  return days;
}

/**
 * Les mêmes cours en sections : une `Map` conserve l'ordre d'insertion, donc
 * celui des journées reçues de l'API.
 *
 * @returns {{ key: string, lessons: object[] }[]}
 */
export const groupByDay = (lessons) =>
  [...indexByDay(lessons)].map(([key, group]) => ({ key, lessons: group }));
