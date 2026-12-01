import { useQuery } from '@tanstack/react-query'
import { PageHeader } from '@/components/common/PageHeader'
import { StatCard } from '@/features/dashboard/components/StatCard'
import { fetchPlatformStats } from '@/features/platform/services/platformService'

function formatMoney(value: number): string {
  return `${Math.round(value).toLocaleString('fr-FR')} XOF`
}

export function PlatformStatsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['platform', 'stats'],
    queryFn: fetchPlatformStats,
  })

  if (isLoading || !data) {
    return <div className="py-12 text-center text-secondary">Chargement des statistiques…</div>
  }

  const maxConsult = Math.max(1, ...data.series_7j.map((d) => d.consultations))

  return (
    <div className="flex flex-col gap-stack-lg">
      <PageHeader
        title="Statistiques globales"
        subtitle="Vue consolidée de l’activité sur toutes les sociétés."
      />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard title="Patients" value={data.patients_total} icon="personal_injury" />
        <StatCard
          title="Consultations"
          value={data.consultations_total}
          subtitle={`${data.consultations_today} aujourd'hui`}
          icon="medical_services"
        />
        <StatCard
          title="RDV / File"
          value={data.rdv_today}
          subtitle={`${data.file_attente_today} en file aujourd'hui`}
          icon="calendar_today"
        />
        <StatCard title="Ordonnances" value={data.ordonnances_total} icon="description" />
        <StatCard title="Factures" value={data.factures_total} icon="receipt_long" />
        <StatCard title="CA encaissé" value={formatMoney(data.ca_paye)} icon="payments" />
        <StatCard title="Impayés" value={formatMoney(data.ca_impaye)} icon="money_off" />
        <StatCard
          title="Sociétés actives"
          value={data.societes_actives}
          subtitle={`sur ${data.societes_total}`}
          icon="apartment"
        />
      </div>

      <div className="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-sm">
        <h3 className="mb-4 text-headline-sm font-semibold text-on-surface">
          Consultations — 7 derniers jours
        </h3>
        {data.series_7j.length === 0 ? (
          <p className="text-body-sm text-secondary">Aucune donnée</p>
        ) : (
          <div className="flex h-40 items-end gap-2">
            {data.series_7j.map((day) => (
              <div key={day.date} className="flex flex-1 flex-col items-center gap-1">
                <span className="text-label-sm text-on-surface-variant">{day.consultations}</span>
                <div
                  className="w-full rounded-t-md bg-primary/80"
                  style={{ height: `${Math.max(8, (day.consultations / maxConsult) * 100)}%` }}
                  title={`${day.label} — ${formatMoney(day.ca)}`}
                />
                <span className="text-label-sm text-secondary">{day.label}</span>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  )
}
