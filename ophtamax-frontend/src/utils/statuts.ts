import type { Consultation, Facture, StatutFileAttente, StatutRdv } from '@/api/types/entities'

/**
 * Référentiel unique des états métier : libellés, couleurs et transitions.
 * Toute l'interface (listes, badges, agenda, file d'attente, menus) s'appuie dessus.
 */

export type BadgeVariant = 'primary' | 'secondary' | 'success' | 'warning' | 'muted' | 'error'

export interface EtatConfig {
  label: string
  variant: BadgeVariant
  icon: string
}

// ── Consultations ────────────────────────────────────────────────────────────

export type StatutConsultation = Consultation['statut']

export const STATUTS_CONSULTATION: Record<StatutConsultation, EtatConfig> = {
  brouillon: { label: 'Brouillon', variant: 'warning', icon: 'edit_note' },
  terminee: { label: 'Terminée', variant: 'success', icon: 'task_alt' },
}

export const ORDRE_CONSULTATION: StatutConsultation[] = ['brouillon', 'terminee']

// ── Rendez-vous ──────────────────────────────────────────────────────────────

export const STATUTS_RDV: Record<StatutRdv, EtatConfig> = {
  planifie: { label: 'Planifié', variant: 'primary', icon: 'event' },
  en_attente: { label: 'En attente', variant: 'secondary', icon: 'hourglass_top' },
  en_consultation: { label: 'En consultation', variant: 'warning', icon: 'visibility' },
  termine: { label: 'Terminé', variant: 'success', icon: 'check_circle' },
  absent: { label: 'Absent', variant: 'error', icon: 'person_off' },
}

export const ORDRE_RDV: StatutRdv[] = ['planifie', 'en_attente', 'en_consultation', 'termine', 'absent']

/** Couleurs des blocs de l'agenda, alignées sur les badges. */
export const STYLE_AGENDA_RDV: Record<StatutRdv, { bg: string; border: string; text: string; dot: string }> = {
  planifie: { bg: 'bg-primary/10', border: 'border-primary/30', text: 'text-primary', dot: 'bg-primary/40' },
  en_attente: { bg: 'bg-secondary/10', border: 'border-secondary/30', text: 'text-secondary', dot: 'bg-secondary/40' },
  en_consultation: { bg: 'bg-amber-100', border: 'border-amber-300', text: 'text-amber-800', dot: 'bg-amber-400' },
  termine: { bg: 'bg-success/10', border: 'border-success/30', text: 'text-success', dot: 'bg-success/40' },
  absent: { bg: 'bg-error/10', border: 'border-error/30', text: 'text-error', dot: 'bg-error/40' },
}

// ── File d'attente ───────────────────────────────────────────────────────────

export const STATUTS_FILE: Record<StatutFileAttente, EtatConfig> = {
  en_attente: STATUTS_RDV.en_attente,
  en_consultation: STATUTS_RDV.en_consultation,
  termine: STATUTS_RDV.termine,
  absent: STATUTS_RDV.absent,
}

export interface TransitionFile {
  vers: StatutFileAttente
  label: string
  icon: string
  style: 'primary' | 'success' | 'danger' | 'neutral'
}

/** Actions proposées selon l'état courant d'un patient dans la file. */
export const TRANSITIONS_FILE: Record<StatutFileAttente, TransitionFile[]> = {
  en_attente: [
    { vers: 'en_consultation', label: 'Appeler', icon: 'play_arrow', style: 'primary' },
    { vers: 'absent', label: 'Absent', icon: 'person_off', style: 'danger' },
  ],
  en_consultation: [
    { vers: 'termine', label: 'Terminer', icon: 'check', style: 'success' },
    { vers: 'en_attente', label: 'Remettre en attente', icon: 'undo', style: 'neutral' },
  ],
  termine: [{ vers: 'en_consultation', label: 'Rouvrir', icon: 'undo', style: 'neutral' }],
  absent: [{ vers: 'en_attente', label: 'Arrivé', icon: 'how_to_reg', style: 'primary' }],
}

// ── Factures ─────────────────────────────────────────────────────────────────

export type StatutFacture = Facture['statut']

export const STATUTS_FACTURE: Record<StatutFacture, EtatConfig> = {
  impayee: { label: 'Impayée', variant: 'error', icon: 'pending' },
  partielle: { label: 'Partielle', variant: 'warning', icon: 'timelapse' },
  payee: { label: 'Payée', variant: 'success', icon: 'paid' },
}

export const ORDRE_FACTURE: StatutFacture[] = ['impayee', 'partielle', 'payee']

// ── Helpers ──────────────────────────────────────────────────────────────────

/** Configuration d'un état, avec repli lisible si la valeur est inconnue. */
export function etat<T extends string>(table: Record<T, EtatConfig>, value: string | null | undefined): EtatConfig {
  return (value && (table as Record<string, EtatConfig>)[value]) || { label: value || '—', variant: 'muted', icon: 'help' }
}
