import { zodResolver } from '@hookform/resolvers/zod'
import { useQuery } from '@tanstack/react-query'
import { useState, type InputHTMLAttributes } from 'react'
import { useForm } from 'react-hook-form'
import { Link, useNavigate } from 'react-router-dom'
import { getErrorMessage } from '@/api/client'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import {
  inscriptionSchema,
  type InscriptionFormData,
} from '@/features/auth/schemas/inscriptionSchema'
import { fetchInscriptionStatus, registerSociete } from '@/features/auth/services/authService'
import { PATHS } from '@/routes/paths'

const LOGO_SRC = '/logo-kahydara.jpg'

export function InscriptionPage() {
  const navigate = useNavigate()
  const [error, setError] = useState<string | null>(null)
  const [successLogin, setSuccessLogin] = useState<string | null>(null)

  const statusQuery = useQuery({
    queryKey: ['auth', 'inscription-status'],
    queryFn: fetchInscriptionStatus,
  })

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<InscriptionFormData>({
    resolver: zodResolver(inscriptionSchema),
    defaultValues: {
      code: '',
      raison_sociale: '',
      nom: '',
      slogan: '',
      adresse: '',
      ville: '',
      pays: '',
      telephone: '',
      email: '',
      nom_dirigeant: '',
      admin_nom: '',
      admin_prenoms: '',
      admin_login: '',
      admin_email: '',
      admin_password: '',
      admin_password_confirm: '',
    },
  })

  const onSubmit = async (data: InscriptionFormData) => {
    setError(null)
    setSuccessLogin(null)
    try {
      const result = await registerSociete(data)
      setSuccessLogin(result.admin_login)
      setTimeout(() => {
        navigate(PATHS.login, { replace: true })
      }, 1800)
    } catch (err) {
      setError(getErrorMessage(err))
    }
  }

  const ouverte = statusQuery.data?.ouverte ?? false
  const platformName = statusQuery.data?.platform_name ?? 'Ophtamax'

  return (
    <div className="flex min-h-screen flex-col items-center justify-center bg-linear-to-br from-surface-bright to-surface-container-high bg-eye-pattern px-4 py-10 font-sans text-on-surface">
      <main className="w-full max-w-2xl">
        <div className="relative overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest/90 p-8 shadow-[0_4px_24px_rgba(0,72,80,0.12)] backdrop-blur-md">
          <div className="mb-6 flex flex-col items-center text-center">
            <img src={LOGO_SRC} alt="Doch Group" className="mb-3 h-16 w-auto object-contain" />
            <h1 className="text-headline-md font-semibold text-primary">{platformName}</h1>
            <p className="mt-1 text-body-sm text-on-surface-variant">
              Inscription d’un nouveau cabinet / société
            </p>
          </div>

          {statusQuery.isLoading ? (
            <p className="py-8 text-center text-secondary">Vérification des inscriptions…</p>
          ) : !ouverte ? (
            <div className="rounded-lg border border-outline-variant bg-surface-container-low px-4 py-6 text-center">
              <MaterialIcon name="lock" className="mb-2 text-[32px] text-secondary" />
              <p className="text-body-md text-on-surface">
                Les inscriptions publiques sont actuellement fermées.
              </p>
              <p className="mt-2 text-body-sm text-secondary">
                Contactez le Super Administrateur pour activer l’option
                « Inscription publique » dans les paramètres plateforme.
              </p>
              <Link
                to={PATHS.login}
                className="mt-4 inline-flex text-label-md font-semibold text-primary hover:underline"
              >
                Retour à la connexion
              </Link>
            </div>
          ) : successLogin ? (
            <div className="rounded-lg border border-primary/30 bg-primary-container/20 px-4 py-6 text-center">
              <MaterialIcon name="check_circle" className="mb-2 text-[32px] text-primary" />
              <p className="text-body-md font-semibold text-on-surface">Cabinet inscrit avec succès</p>
              <p className="mt-2 text-body-sm text-secondary">
                Connectez-vous avec l’identifiant <strong>{successLogin}</strong>
              </p>
            </div>
          ) : (
            <form onSubmit={handleSubmit(onSubmit)} className="space-y-6">
              <section>
                <h2 className="mb-3 text-label-md font-semibold uppercase tracking-wide text-secondary">
                  Société
                </h2>
                <div className="grid gap-4 sm:grid-cols-2">
                  <Field
                    label="Code *"
                    error={errors.code?.message}
                    inputProps={{ ...register('code'), placeholder: 'ex. CLIN01' }}
                  />
                  <Field
                    label="Raison sociale *"
                    error={errors.raison_sociale?.message}
                    inputProps={{ ...register('raison_sociale') }}
                  />
                  <Field label="Nom commercial" inputProps={{ ...register('nom') }} />
                  <Field label="Slogan" inputProps={{ ...register('slogan') }} />
                  <Field label="Ville" inputProps={{ ...register('ville') }} />
                  <Field label="Pays" inputProps={{ ...register('pays') }} />
                  <Field label="Téléphone" inputProps={{ ...register('telephone') }} />
                  <Field
                    label="E-mail société"
                    error={errors.email?.message}
                    inputProps={{ ...register('email'), type: 'email' }}
                  />
                  <div className="sm:col-span-2">
                    <Field label="Adresse" inputProps={{ ...register('adresse') }} />
                  </div>
                  <Field label="Nom du dirigeant" inputProps={{ ...register('nom_dirigeant') }} />
                </div>
              </section>

              <section>
                <h2 className="mb-3 text-label-md font-semibold uppercase tracking-wide text-secondary">
                  Administrateur du cabinet
                </h2>
                <div className="grid gap-4 sm:grid-cols-2">
                  <Field
                    label="Nom *"
                    error={errors.admin_nom?.message}
                    inputProps={{ ...register('admin_nom') }}
                  />
                  <Field
                    label="Prénoms *"
                    error={errors.admin_prenoms?.message}
                    inputProps={{ ...register('admin_prenoms') }}
                  />
                  <Field
                    label="Identifiant *"
                    error={errors.admin_login?.message}
                    inputProps={{ ...register('admin_login'), autoComplete: 'username' }}
                  />
                  <Field
                    label="E-mail"
                    error={errors.admin_email?.message}
                    inputProps={{ ...register('admin_email'), type: 'email' }}
                  />
                  <Field
                    label="Mot de passe *"
                    error={errors.admin_password?.message}
                    inputProps={{
                      ...register('admin_password'),
                      type: 'password',
                      autoComplete: 'new-password',
                    }}
                  />
                  <Field
                    label="Confirmer *"
                    error={errors.admin_password_confirm?.message}
                    inputProps={{
                      ...register('admin_password_confirm'),
                      type: 'password',
                      autoComplete: 'new-password',
                    }}
                  />
                </div>
              </section>

              {error && (
                <div className="rounded-lg bg-error-container px-4 py-3 text-body-sm text-on-error-container">
                  {error}
                </div>
              )}

              <button
                type="submit"
                disabled={isSubmitting}
                className="flex w-full items-center justify-center rounded-lg bg-primary px-4 py-3 text-label-md font-semibold text-on-primary shadow-sm transition hover:bg-primary/90 disabled:opacity-60"
              >
                {isSubmitting ? 'Inscription…' : 'Créer mon cabinet'}
              </button>
            </form>
          )}

          <p className="mt-6 text-center text-body-sm text-secondary">
            Déjà un compte ?{' '}
            <Link to={PATHS.login} className="font-semibold text-primary hover:underline">
              Se connecter
            </Link>
          </p>
        </div>
      </main>
    </div>
  )
}

function Field({
  label,
  error,
  inputProps,
}: {
  label: string
  error?: string
  inputProps: InputHTMLAttributes<HTMLInputElement>
}) {
  return (
    <div>
      <label className="mb-1 block text-label-sm text-on-surface-variant">{label}</label>
      <input
        {...inputProps}
        className="w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2.5 text-body-md shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
      />
      {error && <p className="mt-1 text-label-sm text-error">{error}</p>}
    </div>
  )
}
