import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import {
  PrintDocumentHeader,
  PrintSheet,
  PrintSignature,
} from '@/components/common/PrintDocumentHeader'
import { fetchFacture } from '@/features/facturation/services/facturationService'
import { PATHS } from '@/routes/paths'
import { formatDateFr, formatDateTimeFr } from '@/utils/date'

function formatFcfa(n: number) {
  return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA'
}

const STATUT_LABEL: Record<string, string> = {
  payee: 'Payée',
  partielle: 'Partielle',
  impayee: 'Impayée',
}

export function FacturePrintPage() {
  const { id } = useParams()

  const { data: item } = useQuery({
    queryKey: ['facture', id],
    queryFn: () => fetchFacture(id!),
    enabled: Boolean(id),
  })

  if (!item) {
    return <div className="py-12 text-center text-secondary">Chargement...</div>
  }

  const when = formatDateTimeFr(item.created_at || item.date) || '—'
  const lignes = item.lignes ?? []
  const totalCalcule = lignes.reduce(
    (sum, l) => sum + (Number(l.quantite) || 1) * (Number(l.prix_unitaire) || 0),
    0,
  )
  const totalTtc = Number(item.montant_ttc) || totalCalcule
  const totalHt = Number(item.montant_ht) || totalTtc

  return (
    <PrintSheet
      toolbar={
        <div className="flex flex-wrap items-center justify-between gap-3">
          <Link to={PATHS.facturation} className="flex items-center gap-1 text-primary hover:underline">
            <MaterialIcon name="arrow_back" className="text-[18px]" />
            Retour à la facturation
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
        title="Facture"
        documentRef={item.numero}
        date={item.date}
        message="Reçu de paiement — à conserver."
        columns={[
          {
            title: 'Patient',
            lines: [<strong key="n">{item.patient_name || '—'}</strong>],
          },
          {
            title: 'Paiement',
            lines: [
              `Statut : ${STATUT_LABEL[item.statut] ?? item.statut}`,
              `Mode : ${item.mode_paiement || '—'}`,
              `Émise le : ${formatDateFr(item.date) || '—'}`,
            ],
          },
          {
            title: 'Enregistrement',
            lines: [when, <strong key="m">{formatFcfa(totalTtc)}</strong>],
          },
        ]}
      />

      <section className="mb-4 overflow-hidden rounded border border-[#ccc]">
        <h3 className="bg-[#1a4a5c] px-3 py-1.5 text-[11px] font-bold uppercase tracking-wide text-white">
          Détail des prestations
        </h3>
        <table className="w-full border-collapse text-[12px]">
          <thead>
            <tr className="border-b border-[#ddd] bg-[#f7f7f7] text-left text-[10px] uppercase tracking-wide text-[#666]">
              <th className="px-3 py-2">Désignation</th>
              <th className="px-3 py-2 text-right">Qté</th>
              <th className="px-3 py-2 text-right">P.U.</th>
              <th className="px-3 py-2 text-right">Montant</th>
            </tr>
          </thead>
          <tbody>
            {lignes.length === 0 ? (
              <tr>
                <td colSpan={4} className="px-3 py-4 text-center text-[#888]">
                  Aucune ligne
                </td>
              </tr>
            ) : (
              lignes.map((l, i) => {
                const qte = Number(l.quantite) || 1
                const pu = Number(l.prix_unitaire) || 0
                return (
                  <tr key={`${l.libelle}-${i}`} className="border-b border-[#eee] align-top">
                    <td className="px-3 py-2.5 font-medium text-[#222]">{l.libelle || '—'}</td>
                    <td className="px-3 py-2.5 text-right text-[#444]">{qte}</td>
                    <td className="px-3 py-2.5 text-right text-[#444]">{formatFcfa(pu)}</td>
                    <td className="px-3 py-2.5 text-right font-medium">{formatFcfa(qte * pu)}</td>
                  </tr>
                )
              })
            )}
          </tbody>
        </table>
      </section>

      <div className="mb-6 ml-auto w-full max-w-xs space-y-1 rounded border border-[#ccc] p-3 text-[12px]">
        <div className="flex justify-between text-[#555]">
          <span>Total HT</span>
          <span>{formatFcfa(totalHt)}</span>
        </div>
        <div className="flex justify-between border-t border-[#ddd] pt-2 text-[14px] font-semibold text-[#222]">
          <span>Total TTC</span>
          <span>{formatFcfa(totalTtc)}</span>
        </div>
        <div className="flex justify-between text-[#555]">
          <span>Mode de paiement</span>
          <span>{item.mode_paiement || '—'}</span>
        </div>
        <div className="flex justify-between text-[#555]">
          <span>Statut</span>
          <span>{STATUT_LABEL[item.statut] ?? item.statut}</span>
        </div>
      </div>

      <PrintSignature name="Caisse" role="Facturation" />
    </PrintSheet>
  )
}
