"use client"

import { useState, useEffect } from "react"
import { useRouter } from "next/navigation"
import Link from "next/link"
import { useAuth } from "@/contexts/auth-context"
import { Button } from "@/components/ui/button"
import { registerSchema } from "@/lib/validations/auth"
import { useResendEmail } from "@/lib/hooks/useResendEmail"
import { CheckCircle2, Mail } from "lucide-react"
import { ZodError } from "zod"

const INPUT_BASE = "flex h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1"
const INPUT_NORMAL = `${INPUT_BASE} border-input focus-visible:ring-ring`
const INPUT_ERROR = `${INPUT_BASE} border-destructive focus-visible:ring-destructive`

const translateServerError = (msg: string) => {
    const lower = msg.toLowerCase()
    if (lower.includes("already been taken")) return "Cette valeur est déjà utilisée."
    if (lower.includes("format is invalid") || lower.includes("must be a valid email")) return "L'adresse e-mail est invalide."
    if (lower.includes("valid phone number")) return "Doit être un numéro de téléphone valide."
    if (lower.includes("required")) return "Ce champ est requis."
    if (lower.includes("at least")) {
        const match = lower.match(/\d+/)
        return match ? `Doit contenir au moins ${match[0]} caractères.` : "Trop court."
    }
    if (lower.includes("does not match") || lower.includes("must match") || lower.includes("confirmation")) return "Les mots de passe ne correspondent pas."
    return msg
}

export default function RegisterPage() {
    const { register, user, isLoading: authLoading } = useAuth()
    const router = useRouter()
    const { resendStatus, resendError, cooldownRemaining, handleResendEmail } = useResendEmail()

    const [formData, setFormData] = useState({
        first_name: "",
        last_name: "",
        phone: "",
        email: "",
        password: "",
        password_confirmation: ""
    })

    const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
    const [isLoading, setIsLoading] = useState(false)

    useEffect(() => {
        if (!authLoading && user) {
            router.replace("/dashboard")
        }
    }, [user, authLoading, router])

    const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const { id, value } = e.target
        setFormData((prev) => ({ ...prev, [id]: value }))
        if (fieldErrors[id]) {
            setFieldErrors((prev) => {
                const next = { ...prev }
                delete next[id]
                return next
            })
        }
    }

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setFieldErrors({})

        // Client-side validation with Zod
        const result = registerSchema.safeParse(formData)
        if (!result.success) {
            const errs: Record<string, string> = {}
            for (const issue of result.error.issues) {
                const key = issue.path[0] as string
                if (!errs[key]) {
                    errs[key] = issue.message
                }
            }
            setFieldErrors(errs)
            return
        }

        setIsLoading(true)

        try {
            await register(formData)
            router.push(`/verify-email-sent?email=${encodeURIComponent(formData.email)}`)
        } catch (err: any) {
            if (err.details) {
                // Server-side validation errors mapped per field
                const errs: Record<string, string> = {}
                for (const [key, messages] of Object.entries(err.details)) {
                    if (Array.isArray(messages) && messages.length > 0) {
                        errs[key] = translateServerError(messages[0] as string)
                    }
                }
                setFieldErrors(errs)
            } else {
                // Generic server error — show on the email field as a catch-all
                setFieldErrors({ email: err.message || "Échec de l'inscription." })
            }
        } finally {
            setIsLoading(false)
        }
    }

    const handleResendClick = async () => {
        await handleResendEmail(formData.email)
    }

    if (authLoading || user) {
        return (
            <div className="flex min-h-[80vh] items-center justify-center">
                <div className="h-8 w-8 animate-spin rounded-full border-4 border-primary border-t-transparent"></div>
            </div>
        )
    }

    return (
        <div className="flex min-h-[80vh] items-center justify-center px-4 py-12">
            <div className="w-full max-w-lg space-y-6 rounded-xl border border-border bg-card p-6 shadow-sm sm:p-8">
                <div className="flex justify-center">
                    <Link href="/" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                        ← Retour à l'accueil
                    </Link>
                </div>
                <div className="space-y-2 text-center">
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">Créer un compte</h1>
                    <p className="text-sm text-muted-foreground">
                        Remplissez le formulaire ci-dessous pour rejoindre CERES Académie.
                    </p>
                </div>

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div className="grid grid-cols-2 gap-4">
                        <div className="space-y-2">
                            <label className={`text-sm font-medium leading-none ${fieldErrors.first_name ? 'text-destructive' : ''}`} htmlFor="first_name">
                                Prénom
                            </label>
                            <input
                                id="first_name"
                                value={formData.first_name}
                                onChange={handleChange}
                                className={fieldErrors.first_name ? INPUT_ERROR : INPUT_NORMAL}
                            />
                            {fieldErrors.first_name && (
                                <p className="text-xs text-destructive">{fieldErrors.first_name}</p>
                            )}
                        </div>
                        <div className="space-y-2">
                            <label className={`text-sm font-medium leading-none ${fieldErrors.last_name ? 'text-destructive' : ''}`} htmlFor="last_name">
                                Nom
                            </label>
                            <input
                                id="last_name"
                                value={formData.last_name}
                                onChange={handleChange}
                                className={fieldErrors.last_name ? INPUT_ERROR : INPUT_NORMAL}
                            />
                            {fieldErrors.last_name && (
                                <p className="text-xs text-destructive">{fieldErrors.last_name}</p>
                            )}
                        </div>
                    </div>

                    <div className="space-y-2">
                        <label className={`text-sm font-medium leading-none ${fieldErrors.email ? 'text-destructive' : ''}`} htmlFor="email">
                            Adresse e-mail
                        </label>
                        <input
                            id="email"
                            type="email"
                            placeholder="vous@exemple.com"
                            value={formData.email}
                            onChange={handleChange}
                            className={fieldErrors.email ? INPUT_ERROR : INPUT_NORMAL}
                        />
                        {fieldErrors.email && (
                            <p className="text-xs text-destructive">{fieldErrors.email}</p>
                        )}
                    </div>

                    <div className="space-y-2">
                        <label className={`text-sm font-medium leading-none ${fieldErrors.phone ? 'text-destructive' : ''}`} htmlFor="phone">
                            Numéro de téléphone
                        </label>
                        <input
                            id="phone"
                            type="tel"
                            placeholder="+213 6 12 34 56 78"
                            value={formData.phone}
                            onChange={handleChange}
                            className={fieldErrors.phone ? INPUT_ERROR : INPUT_NORMAL}
                        />
                        {fieldErrors.phone && (
                            <p className="text-xs text-destructive">{fieldErrors.phone}</p>
                        )}
                    </div>

                    <div className="space-y-2">
                        <label className={`text-sm font-medium leading-none ${fieldErrors.password ? 'text-destructive' : ''}`} htmlFor="password">
                            Mot de passe
                        </label>
                        <input
                            id="password"
                            type="password"
                            value={formData.password}
                            onChange={handleChange}
                            className={fieldErrors.password ? INPUT_ERROR : INPUT_NORMAL}
                        />
                        {fieldErrors.password && (
                            <p className="text-xs text-destructive">{fieldErrors.password}</p>
                        )}
                    </div>

                    <div className="space-y-2">
                        <label className={`text-sm font-medium leading-none ${fieldErrors.password_confirmation ? 'text-destructive' : ''}`} htmlFor="password_confirmation">
                            Confirmer le mot de passe
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            value={formData.password_confirmation}
                            onChange={handleChange}
                            className={fieldErrors.password_confirmation ? INPUT_ERROR : INPUT_NORMAL}
                        />
                        {fieldErrors.password_confirmation && (
                            <p className="text-xs text-destructive">{fieldErrors.password_confirmation}</p>
                        )}
                    </div>

                    <Button type="submit" className="w-full mt-2" disabled={isLoading}>
                        {isLoading ? (
                            <span className="flex items-center gap-2">
                                <span className="h-4 w-4 animate-spin rounded-full border-2 border-primary-foreground border-t-transparent"></span>
                                Inscription en cours...
                            </span>
                        ) : (
                            "Créer mon compte"
                        )}
                    </Button>
                </form>

                <div className="text-center text-sm text-muted-foreground">
                    Vous avez déjà un compte ?{" "}
                    <Link href="/login" className="text-primary hover:underline">
                        Se connecter
                    </Link>
                </div>
            </div>
        </div>
    )
}
