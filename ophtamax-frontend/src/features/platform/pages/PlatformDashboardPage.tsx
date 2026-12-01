import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import { PageHeader } from '@/components/common/PageHeader'
import { StatusBadge } from '@/components/common/StatusBadge'
import { StatCard } from '@/features/dashboard/components/StatCard'
import { fetchPlatformSummary } from '@/features/platform/services/platformService'
import { PATHS } from '@/routes/paths'
import { formatDateFr } from '@/utils/date'

export function PlatformDashboardPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['platform', 'summary'],
    queryFn: fetchPlatformSummary,
  })

  if (isLoading || !data) {
    return <div className="py-12 text-center text-secondary">Chargement du tableau de bord…</div>
  }

  return (
    <div className="flex flex-col gap-stack-lg">
      <PageHeader
        title="Plateforme Ophtamax"
        subtitle="Suivi global de toutes les sociétés et de l’activité."
        actions={
          <Link
            to={PATHS.societes}
            className="flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-label-md font-semibold text-on-primary shadow-sm hover:bg-primary/90"
          >
            <MaterialIcon name="apartment" className="text-[18px]" />
            Gérer les sociétés
          </Link>
        }
      />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          title="Sociétés"
          value={data.societes_total}
          subtitle={`${data.societes_actives} actives`}
          icon="apartment"
        />
        <StatCard
          title="Utilisateurs"
          value={data.users_total}
          subtitle="Comptes cabinets"
          icon="group"
        />
        <StatCard
          title="Patients"
          value={data.patients_total}
          subtitle="Tous cabinets"
          icon="personal_injury"
        />
        <StatCard
          title="Consultations"
          value={data.consultations_total}
          subtitle={`${data.consultations_today} aujourd'hui`}
          icon="medical_services"
        />
      </div>

      <div className="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-sm">
        <div className="flex items-center justify-between border-b border-outline-variant px-5 py-4">
          <h3 className="text-headline-sm font-semibold text-on-surface">Sociétés récentes</h3>
          <Link to={PATHS.societes} className="text-label-md text-primary hover:underline">
            Voir tout
          </Link>
        </div>
        <table className="w-full border-collapse text-left">
          <thead className="border-b border-outline-variant bg-surface-container-low">
            <tr>
              {['Code', 'Raison sociale', 'Ville', 'Contact', 'Statut', 'Créée le'].map((h) => (
                <th key={h} className="px-4 py-3 text-label-md text-on-surface-variant">
                  {h}
                </th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-outline-variant">
            {data.recent_societes.length === 0 ? (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-secondary">
                  Aucune société enregistrée
                </td>
              </tr>
            ) : (
              data.recent_societes.map((s) => (
                <tr key={s.id} className="hover:bg-surface-container-low/50">
                  <td className="px-4 py-3 text-body-sm font-medium">{s.code}</td>
                  <td className="px-4 py-3 text-body-sm">{s.raison_sociale || s.nom}</td>
                  <td className="px-4 py-3 text-body-sm text-secondary">{s.ville || '—'}</td>
                  <td className="px-4 py-3 text-body-sm text-secondary">
                    {s.telephone || s.email || '—'}
                  </td>
                  <td className="px-4 py-3">
                    <StatusBadge
                      label={s.actif ? 'Active' : 'Inactive'}
                      variant={s.actif ? 'success' : 'error'}
                    />
                  </td>
                  <td className="px-4 py-3 text-body-sm text-secondary">
                    {formatDateFr(s.created_at) || '—'}
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  )
}
