export type RoleCode = 'SUPER_ADMIN' | 'ADMIN' | 'SEC' | 'OPHT' | 'ASS' | 'COMPTA'

export type Permission =
  | 'platform.manage'
  | 'societes.manage'
  | 'patients.create'
  | 'patients.edit'
  | 'patients.delete'
  | 'consultations.write'
  | 'ordonnance.print'
  | 'facturation.write'
  | 'caisse.access'
  | 'settings.manage'
  | 'users.manage'

export interface User {
  id: string
  nom: string
  prenoms: string
  login_user: string
  email: string
  id_role: RoleCode
  fonction: string
  id_societe?: string | null
}

export interface AuthResponse {
  token: string
  user: User
  permissions: Permission[]
}

export interface PageMeta {
  page: number
  per_page: number
  total: number
  impayes?: number
}

export interface ApiResponse<T> {
  data: T
  message?: string
  meta?: PageMeta
}
