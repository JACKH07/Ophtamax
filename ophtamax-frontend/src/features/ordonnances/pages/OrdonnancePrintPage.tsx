import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import {
  PrintDocumentHeader,
  PrintSheet,
  PrintSignature,
} from '@/components/common/PrintDocumentHeader'
import { fetchOrdonnance } from '@/features/ordonnances/services/ordonnanceService'
import { PATHS } from '@/routes/paths'
import { formatDateFr } from '@/utils/date'

function val(v?: string) {
  const t = (v ?? '').trim()
  return t || '—'
}

export function OrdonnancePrintPage() {
  const { id } = useParams()

  const { data: item } = useQuery({
    queryKey: ['ordonnance', id],
    queryFn: () => fetchOrdonnance(id!),
    enabled: Boolean(id),
  })

  if (!item) {
    return <div className="py-12 text-center text-secondary">Chargement...</div>
  }

  return (
    <PrintSheet
      toolbar={
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex gap-4">
            <Link to={PATHS.ordonnances} className="flex items-center gap-1 text-primary hover:underline">
              <MaterialIcon name="arrow_back" className="text-[18px]" />
              Retour à la liste
            </Link>
            <Link
              to={`${PATHS.ordonnances}/${item.id}/modifier`}
              className="text-secondary hover:text-primary hover:underline"
            >
              Modifier
            </Link>
            {item.patient_id ? (
              <Link
                to={`${PATHS.patients}/${item.patient_id}`}
                className="text-secondary hover:text-primary hover:underline"
              >
                Fiche patient
              </Link>
            ) : null}
          </div>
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
        title="Ordonnance ophtalmologique"
        documentRef={`ORD-${item.id.slice(0, 8).toUpperCase()}`}
        date={item.date}
        message="Ordonnance à présenter en pharmacie."
        columns={[
          {
            title: 'Patient',
            lines: [<strong key="n">{val(item.patient_name)}</strong>],
          },
          {
            title: 'Prescription',
            lines: [
              `Date : ${formatDateFr(item.date) || '—'}`,
              item.diagnostic ? `Diagnostic : ${item.diagnostic}` : 'Diagnostic : —',
            ],
          },
          {
            title: 'Médecin',
            lines: [val(item.medecin), 'Ophtalmologiste'],
          },
        ]}
      />

      <section className="mb-5 overflow-hidden rounded border border-[#ccc]">
        <h3 className="bg-[#1a4a5c] px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-white">
          Traitement prescrit (médicaments)
        </h3>
        <div className="p-4 text-[13px] leading-relaxed text-[#222]">
          <p className="whitespace-pre-wrap">{val(item.contenu)}</p>
        </div>
      </section>

      <section className="mb-6 overflow-hidden rounded border border-[#ccc]">
        <h3 className="bg-[#1a4a5c] px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-white">
          Instructions / Notes
        </h3>
        <div className="p-4 text-[13px] leading-relaxed text-[#222]">
          <p className="whitespace-pre-wrap">{val(item.notes)}</p>
        </div>
      </section>

      <PrintSignature name={item.medecin || 'Médecin'} />
    </PrintSheet>
  )
}
