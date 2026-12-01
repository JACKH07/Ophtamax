import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { type FormEvent, useState } from 'react'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import { PageHeader } from '@/components/common/PageHeader'
import { StatusBadge } from '@/components/common/StatusBadge'
import {
  createSociete,
  fetchSocietes,
  updateSocieteStatus,
} from '@/features/platform/services/platformService'
import { formatDateFr } from '@/utils/date'

const inputClass =
  'w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-body-md focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20'

export function SocietesListPage() {
  const queryClient = useQueryClient()
  const [search, setSearch] = useState('')
  const [modalOpen, setModalOpen] = useState(false)
  const [form, setForm] = useState({
    code: '',
    raison_sociale: '',
    nom: '',
    telephone: '',
    email: '',
    ville: '',
    adresse: '',
    slogan: '',
  })

  const { data: societes = [], isLoading } = useQuery({
    queryKey: ['societes', search],
    queryFn: () => fetchSocietes(search),
  })

  const createMutation = useMutation({
    mutationFn: createSociete,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['societes'] })
      queryClient.invalidateQueries({ queryKey: ['platform'] })
      setModalOpen(false)
      setForm({
        code: '',
        raison_sociale: '',
        nom: '',
        telephone: '',
        email: '',
        ville: '',
        adresse: '',
        slogan: '',
      })
    },
  })

  const toggleMutation = useMutation({
    mutationFn: ({ id, actif }: { id: string; actif: boolean }) => updateSocieteStatus(id, actif),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['societes'] })
      queryClient.invalidateQueries({ queryKey: ['platform'] })
    },
  })

  const onSubmit = (e: FormEvent) => {
    e.preventDefault()
    if (!form.code.trim() || !form.raison_sociale.trim()) return
    createMutation.mutate({
      code: form.code.trim().toUpperCase(),
      raison_sociale: form.raison_sociale.trim(),
      nom: form.nom.trim() || form.raison_sociale.trim(),
      telephone: form.telephone.trim(),
      email: form.email.trim(),
      ville: form.ville.trim(),
      adresse: form.adresse.trim(),
      slogan: form.slogan.trim(),
      actif: true,
    })
  }

  return (
    <div className="flex flex-col gap-stack-lg">
      <PageHeader
        title="Sociétés"
        subtitle="Création et suivi des cabinets inscrits sur la plateforme."
        actions={
          <button
            type="button"
            onClick={() => setModalOpen(true)}
            className="flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-label-md font-semibold text-on-primary shadow-sm hover:bg-primary/90"
          >
            <MaterialIcon name="add" className="text-[18px]" />
            Nouvelle société
          </button>
        }
      />

      <div className="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-sm">
        <label className="mb-1 block text-label-sm text-on-surface-variant">Recherche</label>
        <div className="relative max-w-md">
          <MaterialIcon name="search" className="absolute left-3 top-1/2 -translate-y-1/2 text-outline" />
          <input
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Code, nom, ville, email…"
            className={`${inputClass} pl-10`}
          />
        </div>
      </div>

      <div className="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-sm">
        <table className="w-full border-collapse text-left">
          <thead className="border-b border-outline-variant bg-surface-container-low">
            <tr>
              {['Code', 'Raison sociale', 'Ville', 'Téléphone', 'Email', 'Statut', 'Créée le', 'Actions'].map(
                (h) => (
                  <th
                    key={h}
                    className={`px-4 py-3 text-label-md text-on-surface-variant ${h === 'Actions' ? 'text-right' : ''}`}
                  >
                    {h}
                  </th>
                ),
              )}
            </tr>
          </thead>
          <tbody className="divide-y divide-outline-variant">
            {isLoading ? (
              <tr>
                <td colSpan={8} className="px-4 py-8 text-center text-secondary">
                  Chargement…
                </td>
              </tr>
            ) : societes.length === 0 ? (
              <tr>
                <td colSpan={8} className="px-4 py-8 text-center text-secondary">
                  Aucune société trouvée
                </td>
              </tr>
            ) : (
              societes.map((s) => (
                <tr key={s.id} className="hover:bg-surface-container-low/50">
                  <td className="px-4 py-3 text-body-sm font-medium">{s.code}</td>
                  <td className="px-4 py-3 text-body-sm">{s.raison_sociale || s.nom}</td>
                  <td className="px-4 py-3 text-body-sm text-secondary">{s.ville || '—'}</td>
                  <td className="px-4 py-3 text-body-sm text-secondary">{s.telephone || '—'}</td>
                  <td className="px-4 py-3 text-body-sm text-secondary">{s.email || '—'}</td>
                  <td className="px-4 py-3">
                    <StatusBadge
                      label={s.actif ? 'Active' : 'Inactive'}
                      variant={s.actif ? 'success' : 'error'}
                    />
                  </td>
                  <td className="px-4 py-3 text-body-sm text-secondary">
                    {formatDateFr(s.created_at) || '—'}
                  </td>
                  <td className="px-4 py-3 text-right">
                    <button
                      type="button"
                      disabled={toggleMutation.isPending}
                      onClick={() => toggleMutation.mutate({ id: s.id, actif: !s.actif })}
                      className="rounded-lg border border-outline-variant px-3 py-1.5 text-label-sm text-secondary hover:bg-surface-container-low disabled:opacity-50"
                    >
                      {s.actif ? 'Désactiver' : 'Activer'}
                    </button>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      {modalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm">
          <div className="w-full max-w-lg rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-xl">
            <div className="flex items-center justify-between border-b border-outline-variant px-6 py-4">
              <h2 className="text-headline-sm font-semibold">Nouvelle société</h2>
              <button
                type="button"
                onClick={() => setModalOpen(false)}
                className="rounded-full p-1 text-on-surface-variant hover:bg-surface-container-low"
              >
                <MaterialIcon name="close" />
              </button>
            </div>
            <form onSubmit={onSubmit} className="space-y-3 px-6 py-5">
              <div className="grid gap-3 sm:grid-cols-2">
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Code *</label>
                  <input
                    required
                    value={form.code}
                    onChange={(e) => setForm({ ...form, code: e.target.value })}
                    className={inputClass}
                    placeholder="Ex : KAHY02"
                  />
                </div>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Raison sociale *</label>
                  <input
                    required
                    value={form.raison_sociale}
                    onChange={(e) => setForm({ ...form, raison_sociale: e.target.value })}
                    className={inputClass}
                  />
                </div>
              </div>
              <div>
                <label className="mb-1 block text-label-sm text-secondary">Nom commercial</label>
                <input
                  value={form.nom}
                  onChange={(e) => setForm({ ...form, nom: e.target.value })}
                  className={inputClass}
                />
              </div>
              <div className="grid gap-3 sm:grid-cols-2">
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Téléphone</label>
                  <input
                    value={form.telephone}
                    onChange={(e) => setForm({ ...form, telephone: e.target.value })}
                    className={inputClass}
                  />
                </div>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Email</label>
                  <input
                    type="email"
                    value={form.email}
                    onChange={(e) => setForm({ ...form, email: e.target.value })}
                    className={inputClass}
                  />
                </div>
              </div>
              <div className="grid gap-3 sm:grid-cols-2">
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Ville</label>
                  <input
                    value={form.ville}
                    onChange={(e) => setForm({ ...form, ville: e.target.value })}
                    className={inputClass}
                  />
                </div>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Slogan</label>
                  <input
                    value={form.slogan}
                    onChange={(e) => setForm({ ...form, slogan: e.target.value })}
                    className={inputClass}
                  />
                </div>
              </div>
              <div>
                <label className="mb-1 block text-label-sm text-secondary">Adresse</label>
                <input
                  value={form.adresse}
                  onChange={(e) => setForm({ ...form, adresse: e.target.value })}
                  className={inputClass}
                />
              </div>
              {createMutation.isError && (
                <p className="text-label-sm text-error">Erreur lors de la création.</p>
              )}
              <div className="flex justify-end gap-3 pt-2">
                <button
                  type="button"
                  onClick={() => setModalOpen(false)}
                  className="rounded-lg border border-outline-variant px-4 py-2 text-label-md text-secondary"
                >
                  Annuler
                </button>
                <button
                  type="submit"
                  disabled={createMutation.isPending}
                  className="rounded-lg bg-primary px-5 py-2 text-label-md text-on-primary disabled:opacity-50"
                >
                  {createMutation.isPending ? 'Création…' : 'Créer'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  )
}
