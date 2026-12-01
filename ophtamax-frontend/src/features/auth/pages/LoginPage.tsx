import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { Link, useNavigate } from 'react-router-dom'
import { getErrorMessage } from '@/api/client'
import { USE_MOCK } from '@/api/endpoints'
import { MaterialIcon } from '@/components/common/MaterialIcon'
import { useAuth } from '@/features/auth/hooks/useAuth'
import { loginSchema, type LoginFormData } from '@/features/auth/schemas/loginSchema'
import { login } from '@/features/auth/services/authService'
import { PATHS } from '@/routes/paths'
import { homePathForRole } from '@/routes/rolePermissions'

const LOGO_SRC = '/logo-kahydara.jpg'

/**
 * Page de connexion — auth mock (démo) ou API backend PHP.
 */
export function LoginPage() {
  const navigate = useNavigate()
  const { setAuth } = useAuth()
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [isSubmitting, setIsSubmitting] = useState(false)

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<LoginFormData>({
    resolver: zodResolver(loginSchema),
    defaultValues: { remember: false },
  })

  const onSubmit = async (data: LoginFormData) => {
    setError(null)
    setIsSubmitting(true)
    try {
      const response = await login({
        login: data.login,
        password: data.password,
      })
      setAuth(response.token, response.user, response.permissions)
      navigate(homePathForRole(response.user.id_role), { replace: true })
    } catch (err) {
      setError(getErrorMessage(err))
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="flex min-h-screen flex-col items-center justify-center bg-linear-to-br from-surface-bright to-surface-container-high bg-eye-pattern font-sans text-on-surface">
      <main className="w-full max-w-md px-4 py-8">
        <div className="relative flex w-full flex-col items-center overflow-hidden rounded-xl border border-outline-variant bg-surface-container-lowest/90 p-8 shadow-[0_4px_24px_rgba(0,72,80,0.12)] backdrop-blur-md">
          <div className="mb-8 flex w-full flex-col items-center">
            <img
              src={LOGO_SRC}
              alt="Doch Group"
              className="mb-4 h-20 w-auto object-contain"
            />
            <h1 className="mb-1 text-headline-md font-semibold text-primary">Ophtamax</h1>
            <p className="text-body-sm text-on-surface-variant">Management Platform</p>
          </div>

      

          {USE_MOCK && (
            <div className="mb-6 w-full rounded-lg border border-outline-variant bg-surface-container-low px-4 py-3 text-body-sm text-on-surface-variant">
              <p className="font-semibold text-on-surface">Mode démo</p>
              <p className="mt-1">opht / opht · admin / admin · nkahydara / 12345</p>
            </div>
          )}

          <p className="mb-6 w-full text-center text-body-sm text-on-surface-variant">
            Nouveau cabinet ?{' '}
            <Link to={PATHS.inscription} className="font-semibold text-primary hover:underline">
              S&apos;inscrire
            </Link>
          </p>

          <form onSubmit={handleSubmit(onSubmit)} className="w-full space-y-6">
            <div className="flex w-full flex-col gap-1">
              <label htmlFor="login" className="mb-1 text-label-md font-semibold tracking-wide text-on-surface-variant">
                Identifiant ou e-mail
              </label>
              <div className="relative w-full">
                <MaterialIcon
                  name="person"
                  className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-outline"
                />
                <input
                  id="login"
                  type="text"
                  autoComplete="username"
                  placeholder="Identifiant ou e-mail"
                  className="w-full rounded-lg border border-outline-variant bg-surface-container-lowest py-3 pl-10 pr-4 text-body-md shadow-sm transition-all placeholder:text-outline-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                  {...register('login')}
                />
              </div>
              {errors.login && (
                <p className="text-label-sm text-error">{errors.login.message}</p>
              )}
            </div>

            <div className="flex w-full flex-col gap-1">
              <label htmlFor="password" className="mb-1 text-label-md font-semibold tracking-wide text-on-surface-variant">
                Mot de passe
              </label>
              <div className="relative w-full">
                <MaterialIcon
                  name="lock"
                  className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-outline"
                />
                <input
                  id="password"
                  type={showPassword ? 'text' : 'password'}
                  autoComplete="current-password"
                  placeholder="••••••••"
                  className="w-full rounded-lg border border-outline-variant bg-surface-container-lowest py-3 pl-10 pr-10 text-body-md shadow-sm transition-all placeholder:text-outline-variant focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                  {...register('password')}
                />
                <button
                  type="button"
                  onClick={() => setShowPassword(!showPassword)}
                  className="absolute inset-y-0 right-0 flex items-center pr-3 text-outline transition-colors hover:text-primary focus:outline-none"
                  aria-label={showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
                >
                  <MaterialIcon name={showPassword ? 'visibility' : 'visibility_off'} />
                </button>
              </div>
              {errors.password && (
                <p className="text-label-sm text-error">{errors.password.message}</p>
              )}
            </div>

            {error && (
              <div className="rounded-lg bg-error-container px-4 py-3 text-body-sm text-on-error-container">
                {error}
              </div>
            )}

            <button
              type="submit"
              disabled={isSubmitting}
              className="mt-4 flex w-full items-center justify-center rounded-lg border border-transparent bg-primary px-4 py-3 text-label-md font-semibold tracking-wide text-on-primary shadow-sm transition-all hover:bg-on-primary-fixed-variant focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 active:scale-[0.98] disabled:opacity-60"
            >
              {isSubmitting ? 'Connexion...' : 'Se connecter'}
            </button>
          </form>

          <div className="pointer-events-none absolute -bottom-12 -right-12 h-32 w-32 rounded-full bg-primary-container/20 blur-2xl" />
          <div className="pointer-events-none absolute -left-12 -top-12 h-32 w-32 rounded-full bg-secondary-container/30 blur-2xl" />
        </div>

        <div className="mt-8 w-full text-center">
          <p className="text-body-sm text-on-surface-variant/70">
            © {new Date().getFullYear()} New Cabinet Médical d&apos;Ophtalmologue Kahydara — Doch Group&apos;s
          </p>
        </div>
      </main>
    </div>
  )
}
