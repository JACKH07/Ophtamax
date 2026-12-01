import { useQuery } from '@tanstack/react-query'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import { PageHeader } from '@/components/common/PageHeader'
import { fetchPlatformActivity } from '@/features/platform/services/platformService'
import { formatDateFr } from '@/utils/date'

const TYPE_ICON: Record<string, string> = {
  consultation: 'medical_services',
  patient: 'personal_injury',
  rdv: 'calendar_today',
  file: 'queue',
  facture: 'receipt_long',
  societe: 'apartment',
}

export function PlatformActivityPage() {
  const { data = [], isLoading } = useQuery({
    queryKey: ['platform', 'activity'],
    queryFn: fetchPlatformActivity,
  })

  return (
    <div className="flex flex-col gap-stack-lg">
      <PageHeader
        title="Activité plateforme"
        subtitle="Derniers événements consolidés (patients, consultations, RDV, factures)."
      />

      <div className="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-sm">
        {isLoading ? (
          <p className="px-5 py-10 text-center text-secondary">Chargement…</p>
        ) : data.length === 0 ? (
          <p className="px-5 py-10 text-center text-secondary">Aucune activité récente</p>
        ) : (
          <ul className="divide-y divide-outline-variant">
            {data.map((event, index) => (
              <li key={`${event.type}-${event.ref ?? index}-${event.at}`} className="flex items-start gap-3 px-5 py-3">
                <span className="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-container-high text-primary">
                  <MaterialIcon name={TYPE_ICON[event.type] ?? 'history'} className="text-[20px]" />
                </span>
                <div className="min-w-0 flex-1">
                  <p className="text-body-md text-on-surface">{event.label}</p>
                  <p className="text-label-sm text-secondary">
                    {formatDateFr(event.at) || event.at || '—'}
                    {event.ref ? ` · réf. ${event.ref}` : ''}
                  </p>
                </div>
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  )
}
