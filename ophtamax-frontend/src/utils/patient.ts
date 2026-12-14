/** Affichage et tri : NOM puis PRÉNOM. */
export function formatPatientName(
  nom?: string | null,
  prenom?: string | null,
  fallback = '',
): string {
  const label = `${(nom ?? '').trim()} ${(prenom ?? '').trim()}`.trim()
  return label || fallback
}

export function comparePatientName(
  a: { nom?: string | null; prenom?: string | null },
  b: { nom?: string | null; prenom?: string | null },
): number {
  const opts = { sensitivity: 'base' } as const
  const byNom = (a.nom ?? '').trim().localeCompare((b.nom ?? '').trim(), 'fr', opts)
  if (byNom !== 0) return byNom
  return (a.prenom ?? '').trim().localeCompare((b.prenom ?? '').trim(), 'fr', opts)
}
