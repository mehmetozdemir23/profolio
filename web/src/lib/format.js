/**
 * Formatage des dates.
 *
 * L'API tourne en UTC et manipule des heures « murales » : le créneau saisi
 * à 14h est stocké à 14h. On affiche donc tout en UTC, sans quoi un prof à
 * Paris verrait ses cours décalés de deux heures.
 */

const TZ = "UTC";

const time = new Intl.DateTimeFormat("fr-FR", {
  hour: "2-digit",
  minute: "2-digit",
  timeZone: TZ,
});

const dayLong = new Intl.DateTimeFormat("fr-FR", {
  weekday: "long",
  day: "numeric",
  month: "long",
  timeZone: TZ,
});

const dayShort = new Intl.DateTimeFormat("fr-FR", {
  day: "numeric",
  month: "short",
  timeZone: TZ,
});

const dayFull = new Intl.DateTimeFormat("fr-FR", {
  weekday: "long",
  day: "numeric",
  month: "long",
  year: "numeric",
  timeZone: TZ,
});

const monthLong = new Intl.DateTimeFormat("fr-FR", {
  month: "long",
  year: "numeric",
  timeZone: TZ,
});

const relative = new Intl.RelativeTimeFormat("fr-FR", { numeric: "auto" });

const capitalize = (value) => value.charAt(0).toUpperCase() + value.slice(1);

/** Jour civil UTC, en nombre de jours depuis l'epoch. */
function dayNumber(date) {
  return Math.floor(date.getTime() / 86_400_000);
}

export const formatTime = (iso) => time.format(new Date(iso));

export const formatDate = (iso) => capitalize(dayLong.format(new Date(iso)));

export const formatDateShort = (iso) =>
  dayShort.format(new Date(iso)).replace(".", "");

export const formatDateFull = (iso) => capitalize(dayFull.format(new Date(iso)));

/** « Juillet 2026 » — l'en-tête du calendrier. */
export const formatMonth = (date) => capitalize(monthLong.format(date));

/** « 14:00 – 15:30 » */
export const formatSlot = (startIso, endIso) =>
  `${formatTime(startIso)} – ${formatTime(endIso)}`;

/** « 1 h 30 » — la durée d'un cours. */
export function formatDuration(startIso, endIso) {
  const minutes = Math.round(
    (new Date(endIso).getTime() - new Date(startIso).getTime()) / 60_000,
  );
  const hours = Math.floor(minutes / 60);
  const rest = minutes % 60;

  if (hours === 0) return `${rest} min`;
  if (rest === 0) return `${hours} h`;

  return `${hours} h ${String(rest).padStart(2, "0")}`;
}

/** « Aujourd'hui », « Demain », sinon la date longue. */
export function formatDayLabel(iso) {
  const delta = dayNumber(new Date(iso)) - dayNumber(new Date());

  if (delta === 0) return "Aujourd'hui";
  if (delta === 1) return "Demain";
  if (delta === -1) return "Hier";

  return formatDate(iso);
}

/** « il y a 3 jours », « la semaine prochaine ». */
export function formatRelative(iso) {
  const delta = dayNumber(new Date(iso)) - dayNumber(new Date());

  if (delta === 0) return "aujourd'hui";
  if (Math.abs(delta) < 7) return relative.format(delta, "day");
  if (Math.abs(delta) < 31) return relative.format(Math.trunc(delta / 7), "week");

  return relative.format(Math.trunc(delta / 30), "month");
}

export const isPast = (iso) => new Date(iso).getTime() < Date.now();

/** ISO → valeur d'un `<input type="datetime-local">`. */
export const toDateTimeInput = (iso) => new Date(iso).toISOString().slice(0, 16);

/** ISO → valeur d'un `<input type="date">`. */
export const toDateInput = (iso) => new Date(iso).toISOString().slice(0, 10);

/** Valeur d'un input → ISO UTC, sans réinterprétation par le fuseau du poste. */
export const fromDateTimeInput = (value) => `${value}:00Z`;

export const fromDateInput = (value) => `${value}T00:00:00Z`;

/** Ajoute des minutes à une valeur de `datetime-local`, en restant en UTC. */
export function addMinutesToInput(value, minutes) {
  const shifted = new Date(`${value}:00Z`).getTime() + minutes * 60_000;

  return new Date(shifted).toISOString().slice(0, 16);
}

export function initials(firstName = "", lastName = "") {
  return `${firstName.charAt(0)}${lastName.charAt(0)}`.toUpperCase();
}

export const fullName = (person) =>
  person ? `${person.first_name} ${person.last_name}` : "";
