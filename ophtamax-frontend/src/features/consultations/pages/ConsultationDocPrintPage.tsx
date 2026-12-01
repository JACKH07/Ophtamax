import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import type { ExamenOeil } from '@/api/types/entities'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import {
  PrintDocumentHeader,
  PrintSheet,
  PrintSignature,
} from '@/components/common/PrintDocumentHeader'
import { fetchConsultation } from '@/features/consultations/services/consultationService'
import { PATHS } from '@/routes/paths'
import { formatDateFr } from '@/utils/date'

function val(v?: string) {
  const t = (v ?? '').trim()
  return t || '—'
}

function EyePrintBlock({ title, examen }: { title: string; examen: ExamenOeil }) {
  return (
    <section className="overflow-hidden rounded border border-[#ccc]">
      <h3 className="bg-[#1a4a5c] px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-white">
        {title}
      </h3>
      <div className="space-y-3 p-3 text-[12px] leading-snug text-[#222]">
        <div>
          <p className="mb-1.5 text-[9px] font-bold uppercase tracking-[0.12em] text-[#888]">
            Acuité visuelle
          </p>
          <div className="grid grid-cols-2 gap-x-3 gap-y-1">
            <p>
              <span className="text-[#666]">VL (Sans Corr.)</span>
              <br />
              <strong>{val(examen.vl_sans)}</strong>
            </p>
            <p>
              <span className="text-[#666]">VL (Avec Corr.)</span>
              <br />
              <strong>{val(examen.vl_avec)}</strong>
            </p>
            <p>
              <span className="text-[#666]">VP (Sans Corr.)</span>
              <br />
              <strong>{val(examen.vp_sans)}</strong>
            </p>
            <p>
              <span className="text-[#666]">VP (Avec Corr.)</span>
              <br />
              <strong>{val(examen.vp_avec)}</strong>
            </p>
          </div>
        </div>

        <div>
          <p className="mb-1.5 text-[9px] font-bold uppercase tracking-[0.12em] text-[#888]">
            Réfraction &amp; tension
          </p>
          <div className="grid grid-cols-2 gap-x-3 gap-y-1">
            <p>
              <span className="text-[#666]">Sphère</span>
              <br />
              <strong>{val(examen.sphere)}</strong>
            </p>
            <p>
              <span className="text-[#666]">Cylindre</span>
              <br />
              <strong>{val(examen.cylindre)}</strong>
            </p>
            <p>
              <span className="text-[#666]">Axe (°)</span>
              <br />
              <strong>{val(examen.axe)}</strong>
            </p>
            <p>
              <span className="text-[#666]">PIO (mmHg)</span>
              <br />
              <strong>{val(examen.pio)}</strong>
            </p>
            <p className="col-span-2">
              <span className="text-[#666]">Addition</span>
              <br />
              <strong>{val(examen.addition)}</strong>
            </p>
          </div>
        </div>

        <div>
          <p className="mb-1.5 text-[9px] font-bold uppercase tracking-[0.12em] text-[#888]">
            Examen clinique
          </p>
          <p className="mb-2">
            <span className="text-[#666]">Segment antérieur</span>
            <br />
            <span className="whitespace-pre-wrap">{val(examen.segment_anterieur)}</span>
          </p>
          <p>
            <span className="text-[#666]">Fond d&apos;œil</span>
            <br />
            <span className="whitespace-pre-wrap">{val(examen.fond_oeil)}</span>
          </p>
        </div>
      </div>
    </section>
  )
}

export function ConsultationDocPrintPage() {
  const { id } = useParams()

  const { data: c } = useQuery({
    queryKey: ['consultation', id],
    queryFn: () => fetchConsultation(id!),
    enabled: Boolean(id),
  })

  if (!c) {
    return <div className="py-12 text-center text-secondary">Chargement...</div>
  }

  const prochainRdv = c.prochain_rdv_date
    ? `${formatDateFr(c.prochain_rdv_date)}${c.prochain_rdv_delai ? ` (${c.prochain_rdv_delai})` : ''}`
    : c.prochain_rdv_delai || '—'

  return (
    <PrintSheet
      toolbar={
        <div className="flex flex-wrap items-center justify-between gap-3">
          <Link
            to={`${PATHS.consultations}/${c.id}`}
            className="flex items-center gap-1 text-primary hover:underline"
          >
            <MaterialIcon name="arrow_back" className="text-[18px]" />
            Retour consultation
          </Link>
          <button
            type="button"
            onClick={() => window.print()}
            className="flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-label-md text-on-primary"
          >
            <MaterialIcon name="print" className="text-[18px]" />
            Imprimer
          </button>
        </div>
      }
    >
      <PrintDocumentHeader
        title="Compte-rendu de consultation"
        documentRef={c.dossier_numero ? `Dossier nº ${c.dossier_numero}` : undefined}
        date={c.datecons}
        message="Fiche clinique ophtalmologique."
        columns={[
          {
            title: 'Patient',
            lines: [
              <strong key="n">{c.patient_name || '—'}</strong>,
              c.dossier_numero ? `Dossier #${c.dossier_numero}` : '—',
            ],
          },
          {
            title: 'Consultation',
            lines: [
              formatDateFr(c.datecons) || '—',
              c.statut === 'terminee' ? 'Terminée' : 'Brouillon',
            ],
          },
          {
            title: 'Médecin',
            lines: ['Ophtalmologiste', 'Cabinet'],
          },
        ]}
      />

      <div className="mb-5 grid grid-cols-2 gap-3">
        <EyePrintBlock title="OD — Œil Droit" examen={c.examen_od} />
        <EyePrintBlock title="OG — Œil Gauche" examen={c.examen_og} />
      </div>

      <section className="mb-6 overflow-hidden rounded border border-[#ccc]">
        <h3 className="bg-[#1a4a5c] px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-white">
          Conclusion &amp; Suivi
        </h3>
        <div className="space-y-3 p-3 text-[12px] leading-snug text-[#222]">
          <div>
            <p className="mb-1 text-[9px] font-bold uppercase tracking-[0.12em] text-[#888]">
              Diagnostic
            </p>
            <p className="whitespace-pre-wrap font-medium">{val(c.diagnostic)}</p>
          </div>
          <div>
            <p className="mb-1 text-[9px] font-bold uppercase tracking-[0.12em] text-[#888]">
              Prochain rendez-vous recommandé
            </p>
            <p>{prochainRdv}</p>
          </div>
          <div>
            <p className="mb-1 text-[9px] font-bold uppercase tracking-[0.12em] text-[#888]">
              Conduite à tenir (CAT)
            </p>
            <p className="whitespace-pre-wrap">{val(c.conduite_a_tenir)}</p>
          </div>
        </div>
      </section>

      <PrintSignature />
    </PrintSheet>
  )
}
