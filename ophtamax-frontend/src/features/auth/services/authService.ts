import { apiClient, getAuthToken } from '@/api/client'
import { ENDPOINTS, USE_MOCK } from '@/api/endpoints'
import { mockLogin, mockMe } from '@/api/mock/authMock'
import type { ApiResponse, AuthResponse } from '@/api/types/auth'
import type { Societe } from '@/api/types/entities'
import type { InscriptionFormData } from '@/features/auth/schemas/inscriptionSchema'

export interface LoginCredentials {
  login: string
  password: string
}

export interface InscriptionStatus {
  ouverte: boolean
  platform_name: string
}

export interface RegisterSocieteResult {
  societe: Societe
  admin_login: string
}

export async function login(credentials: LoginCredentials): Promise<AuthResponse> {
  if (USE_MOCK) {
    const result = mockLogin(credentials.login, credentials.password)
    if (!result) {
      throw new Error('Identifiant ou mot de passe incorrect')
    }
    return result
  }

  const { data } = await apiClient.post<ApiResponse<AuthResponse>>(ENDPOINTS.auth.login, credentials)
  return data.data
}

export async function logout(): Promise<void> {
  if (USE_MOCK) return
  await apiClient.post(ENDPOINTS.auth.logout)
}

export async function fetchInscriptionStatus(): Promise<InscriptionStatus> {
  if (USE_MOCK) {
    return { ouverte: true, platform_name: 'Ophtamax' }
  }
  const { data } = await apiClient.get<ApiResponse<InscriptionStatus>>(
    ENDPOINTS.auth.inscriptionStatus,
  )
  return data.data
}

export async function registerSociete(
  payload: InscriptionFormData,
): Promise<RegisterSocieteResult> {
  if (USE_MOCK) {
    throw new Error('Inscription indisponible en mode démo')
  }
  const { admin_password_confirm: _confirm, ...body } = payload
  const { data } = await apiClient.post<ApiResponse<RegisterSocieteResult>>(
    ENDPOINTS.auth.registerSociete,
    {
      ...body,
      code: body.code.toUpperCase(),
      nom: body.nom?.trim() || body.raison_sociale,
    },
  )
  return data.data
}

export async function fetchMe(): Promise<AuthResponse> {
  if (USE_MOCK) {
    const token = getAuthToken()
    if (!token) throw new Error('Non authentifié')
    const result = mockMe(token)
    if (!result) throw new Error('Session invalide')
    return result
  }

  const { data } = await apiClient.get<ApiResponse<AuthResponse>>(ENDPOINTS.auth.me)
  return data.data
}
