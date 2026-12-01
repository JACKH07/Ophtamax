import { z } from 'zod'

export const inscriptionSchema = z
  .object({
    code: z
      .string()
      .min(3, 'Code trop court')
      .max(20, 'Code trop long')
      .regex(/^[A-Za-z0-9_-]+$/, 'Lettres, chiffres, _ ou - uniquement'),
    raison_sociale: z.string().min(2, 'Raison sociale requise'),
    nom: z.string().optional(),
    slogan: z.string().optional(),
    adresse: z.string().optional(),
    ville: z.string().optional(),
    pays: z.string().optional(),
    telephone: z.string().optional(),
    email: z.string().email('E-mail invalide').optional().or(z.literal('')),
    nom_dirigeant: z.string().optional(),
    admin_nom: z.string().min(1, 'Nom requis'),
    admin_prenoms: z.string().min(1, 'Prénoms requis'),
    admin_login: z.string().min(3, 'Identifiant trop court'),
    admin_email: z.string().email('E-mail invalide').optional().or(z.literal('')),
    admin_password: z.string().min(6, 'Au moins 6 caractères'),
    admin_password_confirm: z.string().min(1, 'Confirmation requise'),
  })
  .refine((data) => data.admin_password === data.admin_password_confirm, {
    message: 'Les mots de passe ne correspondent pas',
    path: ['admin_password_confirm'],
  })

export type InscriptionFormData = z.infer<typeof inscriptionSchema>
