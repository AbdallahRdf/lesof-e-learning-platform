import { z } from 'zod'

export const loginSchema = z.object({
    email: z
        .string()
        .min(1, "L'adresse e-mail est requise.")
        .email("L'adresse e-mail est invalide."),
    password: z
        .string()
        .min(1, "Le mot de passe est requis."),
})

export type LoginFormData = z.infer<typeof loginSchema>

export const registerSchema = z.object({
    first_name: z
        .string()
        .min(1, "Le prénom est requis.")
        .max(100, "Le prénom ne doit pas dépasser 100 caractères."),
    last_name: z
        .string()
        .min(1, "Le nom est requis.")
        .max(100, "Le nom ne doit pas dépasser 100 caractères."),
    phone: z
        .string()
        .min(1, "Le numéro de téléphone est requis.")
        .max(30, "Le numéro de téléphone ne doit pas dépasser 30 caractères."),
    email: z
        .string()
        .min(1, "L'adresse e-mail est requise.")
        .email("L'adresse e-mail est invalide."),
    password: z
        .string()
        .min(8, "Le mot de passe doit contenir au moins 8 caractères."),
    password_confirmation: z
        .string()
        .min(8, "La confirmation doit contenir au moins 8 caractères."),
}).refine((data) => data.password === data.password_confirmation, {
    message: "Les mots de passe ne correspondent pas.",
    path: ["password_confirmation"],
})

export type RegisterFormData = z.infer<typeof registerSchema>
