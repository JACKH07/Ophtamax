import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link } from 'react-router-dom'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import { StatusBadge } from '@/components/common/StatusBadge'
import { fetchFileAttente, updateFileAttenteStatut } from '@/features/agenda/services/agendaService'
import { PATHS } from '@/routes/paths'
import type { FileAttenteItem, StatutFileAttente } from '@/api/types/entities'
import { getErrorMessage } from '@/api/client'
import { STATUTS_FILE, TRANSITIONS_FILE, etat, type TransitionFile } from '@/utils/statuts'

// ── Constantes ────────────────────────────────────────────────────────────────

const POLLING_INTERVAL_MS = 30_000 // 30 secondes


// ── Helpers ───────────────────────────────────────────────────────────────────

function minutesWait(iso: string): number {
  return Math.floor((Date.now() - new Date(iso).getTime()) / 60_000)
}

// ── Composant ─────────────────────────────────────────────────────────────────

export function FileAttenteWidget() {
  const queryClient = useQueryClient()
  const today = new Date().toISOString().slice(0, 10)

  const { data: file = [], dataUpdatedAt } = useQuery({
    queryKey: ['file-attente', today],
    queryFn: () => fetchFileAttente(today),
    refetchInterval: POLLING_INTERVAL_MS,
  })

  const mutation = useMutation({
    mutationFn: ({ id, statut }: { id: string; statut: StatutFileAttente }) =>
      updateFileAttenteStatut(id, statut),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['file-attente'] })
      queryClient.invalidateQueries({ queryKey: ['agenda'] })
    },
  })

  const [showClos, setShowClos] = useState(false)
  const changeStatut = (id: string) => (statut: StatutFileAttente) => mutation.mutate({ id, statut })
  const actifs = file.filter((f) => f.statut !== 'termine' && f.statut !== 'absent')
  const termines = file.filter((f) => f.statut === 'termine' || f.statut === 'absent')

  const lastSync = new Date(dataUpdatedAt).toLocaleTimeString('fr-FR', {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  })

  return (
    <div className="flex h-full flex-col rounded-xl border border-outline-variant bg-surface-container-lowest shadow-sm">
      {/* En-tête */}
      <div className="flex items-center justify-between border-b border-outline-variant px-5 py-4">
        <div>
          <h3 className="text-headline-sm font-semibold text-on-surface">File d&apos;attente</h3>
          <p className="text-label-sm text-secondary">
            {actifs.length} patient{actifs.length > 1 ? 's' : ''} en attente
          </p>
        </div>
        <div className="flex items-center gap-1.5 rounded-full bg-surface-container-low px-2.5 py-1 text-label-sm text-secondary">
          <MaterialIcon name="sync" className="text-[14px]" />
          {lastSync}
        </div>
      </div>

      {/* Liste active */}
      <div className="flex-1 divide-y divide-outline-variant overflow-y-auto">
        {actifs.length === 0 ? (
          <div className="flex flex-col items-center justify-center gap-2 py-10 text-secondary">
            <MaterialIcon name="people" className="text-[32px] opacity-40" />
            <p className="text-label-sm">File vide pour aujourd&apos;hui</p>
          </div>
        ) : (
          actifs.map((item, index) => (
            <FileAttenteRow
              key={item.id}
              item={item}
              position={index + 1}
              pending={mutation.isPending}
              onAction={changeStatut(item.id)}
            />
          ))
        )}
      </div>

      {mutation.isError && (
        <p className="border-t border-outline-variant px-5 py-2 text-label-sm text-error">
          {getErrorMessage(mutation.error)}
        </p>
      )}

      {/* Terminés / absents du jour : consultables et réversibles */}
      {termines.length > 0 && (
        <div className="border-t border-outline-variant">
          <button
            type="button"
            onClick={() => setShowClos((v) => !v)}
            className="flex w-full items-center justify-between px-5 py-3 text-label-sm text-secondary hover:bg-surface-container-low"
          >
            <span>
              <MaterialIcon name="check_circle" className="mr-1 inline text-[14px] text-success" />
              {termines.length} patient{termines.length > 1 ? 's' : ''} terminé
              {termines.length > 1 ? 's' : ''} ou absent{termines.length > 1 ? 's' : ''} aujourd&apos;hui
            </span>
            <MaterialIcon name={showClos ? 'expand_less' : 'expand_more'} className="text-[18px]" />
          </button>
          {showClos && (
            <div className="max-h-64 divide-y divide-outline-variant overflow-y-auto">
              {termines.map((item, index) => (
                <FileAttenteRow
                  key={item.id}
                  item={item}
                  position={index + 1}
                  pending={mutation.isPending}
                  onAction={changeStatut(item.id)}
                />
              ))}
            </div>
          )}
        </div>
      )}
    </div>
  )
}

// ── Ligne file d'attente ──────────────────────────────────────────────────────

interface FileAttenteRowProps {
  item: FileAttenteItem
  position: number
  pending: boolean
  onAction: (statut: StatutFileAttente) => void
}

const ACTION_STYLES: Record<TransitionFile['style'], string> = {
  primary: 'bg-primary text-on-primary hover:bg-primary/90',
  success: 'bg-success text-on-success hover:bg-success/90',
  danger: 'border border-error/30 text-error hover:bg-error/5',
  neutral: 'border border-outline-variant text-secondary hover:bg-surface-container-low',
}

function FileAttenteRow({ item, position, pending, onAction }: FileAttenteRowProps) {
  const cfg = etat(STATUTS_FILE, item.statut)
  const transitions = TRANSITIONS_FILE[item.statut] ?? []
  const wait = minutesWait(item.heure_arrivee)

  return (
    <div className="px-5 py-4">
      <div className="mb-2.5 flex items-start gap-3">
        {/* Numéro de position */}
        <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-surface-container-low text-label-sm font-bold text-secondary">
          {position}
        </span>

        <div className="flex-1 min-w-0">
          <div className="flex items-center justify-between gap-2">
            <h4 className="text-label-md font-semibold text-on-surface truncate">
              {item.patient_name}
            </h4>
            <StatusBadge label={cfg.label} variant={cfg.variant} />
          </div>
          <p className="text-label-sm text-secondary truncate">{item.motif}</p>
          <p className="mt-0.5 text-label-sm text-on-surface-variant">
            Arrivée : {new Date(item.heure_arrivee).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}
            {wait > 0 && item.statut === 'en_attente' && (
              <span className={`ml-2 font-medium ${wait > 30 ? 'text-error' : 'text-secondary'}`}>
                ({wait} min d&apos;attente)
              </span>
            )}
          </p>
        </div>
      </div>

      {/* Actions */}
      <div className="flex flex-wrap gap-2">
        {transitions.map((t) => (
          <button
            key={t.vers}
            type="button"
            disabled={pending}
            onClick={() => onAction(t.vers)}
            className={`flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-label-sm disabled:opacity-50 ${ACTION_STYLES[t.style]}`}
          >
            <MaterialIcon name={t.icon} className="text-[14px]" />
            {t.label}
          </button>
        ))}
        <Link
          to={
            item.patient_id
              ? `${PATHS.consultations}/nouvelle?patient=${item.patient_id}`
              : PATHS.consultations + '/nouvelle'
          }
          className="flex items-center gap-1.5 rounded-lg border border-outline-variant px-3 py-1.5 text-label-sm text-secondary hover:bg-surface-container-low"
        >
          <MaterialIcon name="description" className="text-[14px]" />
          Consultation
        </Link>
      </div>
    </div>
  )
}
