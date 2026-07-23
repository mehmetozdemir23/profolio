/**
 * Grille de calendrier.
 *
 * Tout est calculé en UTC, comme le reste de l'application : la clé d'un jour
 * est `starts_at.slice(0, 10)`, donc la grille doit parler la même langue.
 */

const DAY = 86_400_000;

/** Semaine à la française : le lundi ouvre, le dimanche ferme. */
export const WEEKDAYS = ["Lun", "Mar", "Mer", "Jeu", "Ven", "Sam", "Dim"];

/** Date → « YYYY-MM-DD », en UTC. */
export const dayKey = (date) => date.toISOString().slice(0, 10);

export const startOfMonth = (date) =>
  new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth(), 1));

export const addMonths = (date, count) =>
  new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + count, 1));

/**
 * Les 42 cases d'un mois — six semaines pleines, pour que la grille garde la
 * même hauteur d'un mois à l'autre et que la mise en page ne saute pas.
 */
export function monthGrid(month) {
  const first = startOfMonth(month);
  // getUTCDay() : 0 = dimanche. On décale pour partir du lundi.
  const start = first.getTime() - ((first.getUTCDay() + 6) % 7) * DAY;
  const todayKey = dayKey(new Date());

  return Array.from({ length: 42 }, (_, index) => {
    const date = new Date(start + index * DAY);
    const key = dayKey(date);

    return {
      key,
      date,
      number: date.getUTCDate(),
      inMonth: date.getUTCMonth() === first.getUTCMonth(),
      isToday: key === todayKey,
      isWeekend: date.getUTCDay() % 6 === 0,
    };
  });
}
