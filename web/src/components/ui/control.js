/** Habillage commun aux champs de saisie ; le focus vient de la règle globale. */
export const control = [
  "w-full rounded-md border border-line bg-surface px-3 text-sm text-ink",
  "transition-colors duration-150 ease-out",
  "hover:border-line-strong",
  "aria-[invalid=true]:border-danger aria-[invalid=true]:bg-danger-soft/40",
  "disabled:cursor-not-allowed disabled:opacity-50",
].join(" ");
