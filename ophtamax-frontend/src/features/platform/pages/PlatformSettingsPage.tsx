import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import type { PlatformSettings } from '@/api/types/entities'
import { PageHeader } from '@/components/common/PageHeader'
import {
  fetchPlatformSettings,
  updatePlatformSettings,
} from '@/features/platform/services/platformService'

const EMPTY: PlatformSettings = {
  platform_name: '',
  support_email: '',
  inscription_ouverte: '0',
  session_timeout_min: '30',
  devise_defaut: 'XOF',
  message_maintenance: '',
}

export function PlatformSettingsPage() {
  const queryClient = useQueryClient()
  const [draft, setDraft] = useState<PlatformSettings>(EMPTY)

  const settingsQuery = useQuery({
    queryKey: ['platform', 'settings'],
    queryFn: fetchPlatformSettings,
  })

  useEffect(() => {
    if (settingsQuery.data) {
      setDraft(settingsQuery.data)
    }
  }, [settingsQuery.data])

  const saveMutation = useMutation({
    mutationFn: updatePlatformSettings,
    onSuccess: (data) => {
      queryClient.setQueryData(['platform', 'settings'], data)
      setDraft(data)
    },
  })

  return (
    <div className="flex flex-col gap-stack-lg">
      <PageHeader
        title="Paramètres plateforme"
        subtitle="Configuration globale Ophtamax (hors paramètres d’un cabinet)."
      />

      <div className="max-w-xl rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-sm">
        <div className="mb-4">
          <label className="mb-1 block text-label-sm text-on-surface-variant">Nom de la plateforme</label>
          <input
            value={draft.platform_name}
            onChange={(e) => setDraft({ ...draft, platform_name: e.target.value })}
            className="w-full rounded-lg border border-outline-variant px-3 py-2 text-body-md focus:border-primary focus:outline-none"
          />
        </div>

        <div className="mb-4">
          <label className="mb-1 block text-label-sm text-on-surface-variant">E-mail support</label>
          <input
            type="email"
            value={draft.support_email}
            onChange={(e) => setDraft({ ...draft, support_email: e.target.value })}
            className="w-full rounded-lg border border-outline-variant px-3 py-2 text-body-md focus:border-primary focus:outline-none"
          />
        </div>

        <div className="mb-4 grid gap-4 sm:grid-cols-2">
          <div>
            <label className="mb-1 block text-label-sm text-on-surface-variant">
              Timeout session (min)
            </label>
            <input
              type="number"
              min={5}
              max={480}
              value={draft.session_timeout_min}
              onChange={(e) => setDraft({ ...draft, session_timeout_min: e.target.value })}
              className="w-full rounded-lg border border-outline-variant px-3 py-2 text-body-md focus:border-primary focus:outline-none"
            />
          </div>
          <div>
            <label className="mb-1 block text-label-sm text-on-surface-variant">Devise par défaut</label>
            <input
              value={draft.devise_defaut}
              onChange={(e) => setDraft({ ...draft, devise_defaut: e.target.value })}
              className="w-full rounded-lg border border-outline-variant px-3 py-2 text-body-md focus:border-primary focus:outline-none"
            />
          </div>
        </div>

        <label className="mb-4 flex items-center gap-2 text-body-md text-on-surface">
          <input
            type="checkbox"
            checked={draft.inscription_ouverte === '1'}
            onChange={(e) =>
              setDraft({ ...draft, inscription_ouverte: e.target.checked ? '1' : '0' })
            }
            className="h-4 w-4 rounded border-outline-variant text-primary"
          />
          Inscription publique des sociétés ouverte
        </label>

        <div className="mb-6">
          <label className="mb-1 block text-label-sm text-on-surface-variant">
            Message de maintenance
          </label>
          <textarea
            rows={3}
            value={draft.message_maintenance}
            onChange={(e) => setDraft({ ...draft, message_maintenance: e.target.value })}
            placeholder="Laisser vide si aucune maintenance"
            className="w-full rounded-lg border border-outline-variant px-3 py-2 text-body-md focus:border-primary focus:outline-none"
          />
        </div>

        <button
          type="button"
          disabled={saveMutation.isPending}
          onClick={() => saveMutation.mutate(draft)}
          className="rounded-lg bg-primary px-4 py-2 text-label-md text-on-primary disabled:opacity-60"
        >
          {saveMutation.isPending ? 'Enregistrement…' : 'Enregistrer'}
        </button>
        {saveMutation.isSuccess && (
          <p className="mt-3 text-label-sm text-primary">Paramètres enregistrés.</p>
        )}
        {saveMutation.isError && (
          <p className="mt-3 text-label-sm text-error">Échec de l’enregistrement.</p>
        )}
      </div>
    </div>
  )
}
