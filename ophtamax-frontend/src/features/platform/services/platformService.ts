import { apiClient } from '@/api/client'
import { ENDPOINTS, USE_MOCK } from '@/api/endpoints'
import type { ApiResponse } from '@/api/types/auth'
import type {
  PlatformActivityEvent,
  PlatformSettings,
  PlatformStats,
  PlatformSummary,
  Societe,
  SocieteFormData,
} from '@/api/types/entities'

const mockSummary: PlatformSummary = {
  societes_total: 1,
  societes_actives: 1,
  societes_inactives: 0,
  users_total: 2,
  patients_total: 0,
  consultations_total: 0,
  consultations_today: 0,
  recent_societes: [],
}

const mockStats: PlatformStats = {
  societes_total: 1,
  societes_actives: 1,
  users_total: 2,
  patients_total: 0,
  consultations_total: 0,
  consultations_today: 0,
  rdv_today: 0,
  file_attente_today: 0,
  ordonnances_total: 0,
  factures_total: 0,
  ca_paye: 0,
  ca_impaye: 0,
  series_7j: [],
}

const mockSettings: PlatformSettings = {
  platform_name: 'Ophtamax',
  support_email: 'support@ophtamax.local',
  inscription_ouverte: '0',
  session_timeout_min: '30',
  devise_defaut: 'XOF',
  message_maintenance: '',
}

export async function fetchPlatformSummary(): Promise<PlatformSummary> {
  if (USE_MOCK) return mockSummary
  const { data } = await apiClient.get<ApiResponse<PlatformSummary>>(ENDPOINTS.platform.summary)
  return data.data
}

export async function fetchSocietes(q = ''): Promise<Societe[]> {
  if (USE_MOCK) return []
  const { data } = await apiClient.get<ApiResponse<Societe[]>>(ENDPOINTS.societes.list, {
    params: q.trim() ? { q: q.trim() } : undefined,
  })
  return data.data
}

export async function createSociete(payload: SocieteFormData): Promise<Societe> {
  if (USE_MOCK) {
    return {
      id: String(Date.now()),
      code: payload.code,
      raison_sociale: payload.raison_sociale,
      nom: payload.nom || payload.raison_sociale,
      slogan: payload.slogan ?? '',
      sigle: '',
      adresse: payload.adresse ?? '',
      ville: payload.ville ?? '',
      pays: payload.pays ?? '',
      telephone: payload.telephone ?? '',
      contact: payload.contact ?? payload.telephone ?? '',
      email: payload.email ?? '',
      site_web: '',
      nom_dirigeant: payload.nom_dirigeant ?? '',
      devise: 'XOF',
      actif: payload.actif ?? true,
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString(),
    }
  }
  const { data } = await apiClient.post<ApiResponse<Societe>>(ENDPOINTS.societes.list, payload)
  return data.data
}

export async function updateSocieteStatus(id: string, actif: boolean): Promise<Societe> {
  if (USE_MOCK) throw new Error('Mock non supporté')
  const { data } = await apiClient.put<ApiResponse<Societe>>(ENDPOINTS.societes.detail(id), { actif })
  return data.data
}

export async function fetchPlatformStats(): Promise<PlatformStats> {
  if (USE_MOCK) return mockStats
  const { data } = await apiClient.get<ApiResponse<PlatformStats>>(ENDPOINTS.platform.stats)
  return data.data
}

export async function fetchPlatformActivity(): Promise<PlatformActivityEvent[]> {
  if (USE_MOCK) return []
  const { data } = await apiClient.get<ApiResponse<PlatformActivityEvent[]>>(
    ENDPOINTS.platform.activity,
  )
  return data.data
}

export async function fetchPlatformSettings(): Promise<PlatformSettings> {
  if (USE_MOCK) return mockSettings
  const { data } = await apiClient.get<ApiResponse<PlatformSettings>>(ENDPOINTS.parametres.platform)
  return { ...mockSettings, ...data.data }
}

export async function updatePlatformSettings(
  payload: Partial<PlatformSettings>,
): Promise<PlatformSettings> {
  if (USE_MOCK) return { ...mockSettings, ...payload }
  const { data } = await apiClient.put<ApiResponse<PlatformSettings>>(
    ENDPOINTS.parametres.platform,
    payload,
  )
  return { ...mockSettings, ...data.data }
}
