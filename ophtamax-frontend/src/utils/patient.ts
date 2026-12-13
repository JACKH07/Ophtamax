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
  a: { nom: string; prenom: string },
  b: { nom: string; prenom: string },
): number {
  const byNom = a.nom.localeCompare(b.nom, 'fr', { sensitivity: 'base' })
  if (byNom !== 0) return byNom
  return a.prenom.localeCompare(b.prenom, 'fr', { sensitivity: 'base' })
}
