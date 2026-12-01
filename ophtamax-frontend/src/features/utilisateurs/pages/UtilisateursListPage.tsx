import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { type FormEvent, useMemo, useState } from 'react'
import { getErrorMessage } from '@/api/client'
import type { RoleCode } from '@/api/types/auth'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import { PageHeader } from '@/components/common/PageHeader'
import { Pagination } from '@/components/common/Pagination'
import { StatusBadge } from '@/components/common/StatusBadge'
import { fetchSocietes } from '@/features/platform/services/platformService'
import {
  createUser,
  deleteUser,
  fetchUsers,
} from '@/features/utilisateurs/services/userService'
import { usePermissions } from '@/hooks/usePermissions'
import { useAuthStore } from '@/stores/authStore'
import { slicePage } from '@/utils/pagination'

const ROLE_LABELS: Record<string, string> = {
  SUPER_ADMIN: 'Super Administrateur',
  ADMIN: 'Administrateur',
  SEC: 'Secrétaire',
  OPHT: 'Ophtalmologiste',
  ASS: 'Assistant',
  COMPTA: 'Comptable',
}

const CABINET_ROLES: { value: RoleCode; label: string }[] = [
  { value: 'ADMIN', label: 'Administrateur' },
  { value: 'SEC', label: 'Secrétaire' },
  { value: 'OPHT', label: 'Ophtalmologiste' },
  { value: 'ASS', label: 'Assistant' },
  { value: 'COMPTA', label: 'Comptable' },
]

const inputClass =
  'w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-body-md focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20'

const EMPTY_FORM = {
  nom: '',
  prenoms: '',
  login_user: '',
  email: '',
  password: '',
  id_role: 'SEC' as RoleCode,
  fonction: '',
  id_societe: '',
}

export function UtilisateursListPage() {
  const { can } = usePermissions()
  const currentUser = useAuthStore((s) => s.user)
  const isSuperAdmin = currentUser?.id_role === 'SUPER_ADMIN'
  const queryClient = useQueryClient()
  const [page, setPage] = useState(1)
  const [modalOpen, setModalOpen] = useState(false)
  const [form, setForm] = useState(EMPTY_FORM)
  const [formError, setFormError] = useState<string | null>(null)

  const { data: users = [] } = useQuery({ queryKey: ['users'], queryFn: fetchUsers })
  const { data: societes = [] } = useQuery({
    queryKey: ['societes', ''],
    queryFn: () => fetchSocietes(''),
    enabled: isSuperAdmin && modalOpen,
  })

  const roleOptions = useMemo(() => {
    if (isSuperAdmin) {
      return [
        { value: 'SUPER_ADMIN' as RoleCode, label: 'Super Administrateur' },
        ...CABINET_ROLES,
      ]
    }
    return CABINET_ROLES
  }, [isSuperAdmin])

  const paged = slicePage(users, page)

  const createMutation = useMutation({
    mutationFn: createUser,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
      setModalOpen(false)
      setForm(EMPTY_FORM)
      setFormError(null)
    },
    onError: (err) => setFormError(getErrorMessage(err)),
  })

  const removeMutation = useMutation({
    mutationFn: deleteUser,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['users'] }),
  })

  const handleOpenModal = () => {
    setFormError(null)
    setForm({
      ...EMPTY_FORM,
      id_societe: isSuperAdmin ? '' : (currentUser?.id_societe ?? ''),
    })
    setModalOpen(true)
  }

  const onSubmit = (e: FormEvent) => {
    e.preventDefault()
    setFormError(null)
    if (!form.nom.trim() || !form.prenoms.trim() || !form.login_user.trim() || !form.password) {
      setFormError('Complétez les champs obligatoires.')
      return
    }
    if (isSuperAdmin && form.id_role !== 'SUPER_ADMIN' && !form.id_societe) {
      setFormError('Choisissez une société pour cet utilisateur.')
      return
    }
    createMutation.mutate({
      nom: form.nom.trim(),
      prenoms: form.prenoms.trim(),
      login_user: form.login_user.trim(),
      email: form.email.trim() || undefined,
      password: form.password,
      id_role: form.id_role,
      fonction: form.fonction.trim() || undefined,
      id_societe:
        form.id_role === 'SUPER_ADMIN'
          ? null
          : isSuperAdmin
            ? form.id_societe
            : currentUser?.id_societe,
    })
  }

  return (
    <div className="flex flex-col gap-stack-lg">
      <PageHeader
        title="Utilisateurs"
        subtitle="Gestion des comptes et rôles."
        actions={
          can('users.manage') ? (
            <button
              type="button"
              onClick={handleOpenModal}
              className="flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-label-md text-on-primary shadow-sm hover:bg-primary/90"
            >
              <MaterialIcon name="person_add" className="text-[18px]" /> Nouvel utilisateur
            </button>
          ) : undefined
        }
      />
      <div className="overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest shadow-sm">
        <table className="w-full border-collapse text-left">
          <thead className="border-b border-outline-variant bg-surface-container-low">
            <tr>
              {['Nom', 'Identifiant', 'Email', 'Rôle', 'Fonction', 'Statut', 'Actions'].map((h) => (
                <th key={h} className="px-4 py-3 text-label-md text-on-surface-variant">{h}</th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-outline-variant">
            {paged.items.length === 0 ? (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-secondary">
                  Aucun utilisateur
                </td>
              </tr>
            ) : (
              paged.items.map((u) => {
                const label = `${u.prenoms} ${u.nom}`.trim() || u.login_user
                return (
                  <tr key={u.id} className="hover:bg-surface-container-low/50">
                    <td className="px-4 py-3 font-medium">{label}</td>
                    <td className="px-4 py-3 text-body-sm">{u.login_user}</td>
                    <td className="px-4 py-3 text-body-sm">{u.email}</td>
                    <td className="px-4 py-3">
                      <StatusBadge label={ROLE_LABELS[u.id_role] ?? u.id_role} variant="primary" />
                    </td>
                    <td className="px-4 py-3 text-body-sm">{u.fonction}</td>
                    <td className="px-4 py-3">
                      <StatusBadge label={u.actif ? 'Actif' : 'Inactif'} variant={u.actif ? 'success' : 'muted'} />
                    </td>
                    <td className="px-4 py-3">
                      {can('users.manage') && u.id !== currentUser?.id && (
                        <button
                          type="button"
                          title="Supprimer"
                          disabled={removeMutation.isPending}
                          onClick={() => {
                            if (window.confirm(`Supprimer l'utilisateur « ${label} » ?`)) {
                              removeMutation.mutate(u.id)
                            }
                          }}
                          className="rounded-md p-1.5 text-secondary hover:bg-error-container hover:text-error disabled:opacity-50"
                        >
                          <MaterialIcon name="delete" className="text-[18px]" />
                        </button>
                      )}
                    </td>
                  </tr>
                )
              })
            )}
          </tbody>
        </table>
        <Pagination page={paged.page} perPage={paged.perPage} total={paged.total} onPageChange={setPage} />
      </div>

      {modalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-on-surface/40 p-4">
          <div
            className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl border border-outline-variant bg-surface-container-lowest shadow-xl"
            role="dialog"
            aria-labelledby="user-modal-title"
          >
            <div className="sticky top-0 flex items-center justify-between border-b border-outline-variant bg-surface-container-lowest px-6 py-4">
              <h2 id="user-modal-title" className="text-headline-sm font-semibold text-on-surface">
                Nouvel utilisateur
              </h2>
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
                <h3 className="sm:col-span-2 text-label-sm font-semibold uppercase tracking-wide text-secondary">
                  Identité
                </h3>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Nom *</label>
                  <input
                    required
                    value={form.nom}
                    onChange={(e) => setForm({ ...form, nom: e.target.value })}
                    className={inputClass}
                  />
                </div>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Prénoms *</label>
                  <input
                    required
                    value={form.prenoms}
                    onChange={(e) => setForm({ ...form, prenoms: e.target.value })}
                    className={inputClass}
                  />
                </div>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Identifiant *</label>
                  <input
                    required
                    autoComplete="off"
                    value={form.login_user}
                    onChange={(e) => setForm({ ...form, login_user: e.target.value })}
                    className={inputClass}
                  />
                </div>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">E-mail</label>
                  <input
                    type="email"
                    value={form.email}
                    onChange={(e) => setForm({ ...form, email: e.target.value })}
                    className={inputClass}
                  />
                </div>
                <div className="sm:col-span-2">
                  <label className="mb-1 block text-label-sm text-secondary">Mot de passe *</label>
                  <input
                    required
                    type="password"
                    minLength={6}
                    autoComplete="new-password"
                    value={form.password}
                    onChange={(e) => setForm({ ...form, password: e.target.value })}
                    className={inputClass}
                  />
                </div>
              </div>

              <div className="grid gap-3 sm:grid-cols-2">
                <h3 className="sm:col-span-2 text-label-sm font-semibold uppercase tracking-wide text-secondary">
                  Rôle
                </h3>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Rôle *</label>
                  <select
                    value={form.id_role}
                    onChange={(e) =>
                      setForm({
                        ...form,
                        id_role: e.target.value as RoleCode,
                        id_societe: e.target.value === 'SUPER_ADMIN' ? '' : form.id_societe,
                      })
                    }
                    className={inputClass}
                  >
                    {roleOptions.map((r) => (
                      <option key={r.value} value={r.value}>
                        {r.label}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="mb-1 block text-label-sm text-secondary">Fonction affichée</label>
                  <input
                    value={form.fonction}
                    onChange={(e) => setForm({ ...form, fonction: e.target.value })}
                    placeholder="Optionnel"
                    className={inputClass}
                  />
                </div>
                {isSuperAdmin && form.id_role !== 'SUPER_ADMIN' && (
                  <div className="sm:col-span-2">
                    <label className="mb-1 block text-label-sm text-secondary">Société *</label>
                    <select
                      required
                      value={form.id_societe}
                      onChange={(e) => setForm({ ...form, id_societe: e.target.value })}
                      className={inputClass}
                    >
                      <option value="">— Choisir —</option>
                      {societes.map((s) => (
                        <option key={s.id} value={s.id}>
                          {s.code} — {s.raison_sociale || s.nom}
                        </option>
                      ))}
                    </select>
                  </div>
                )}
              </div>

              {formError && (
                <p className="rounded-lg bg-error-container px-3 py-2 text-label-sm text-on-error-container">
                  {formError}
                </p>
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