"use client"

import { useState, useEffect } from "react"
import { useRouter } from "next/navigation"
import Link from "next/link"
import { useAuth } from "@/contexts/auth-context"
import { Button } from "@/components/ui/button"
import { loginSchema } from "@/lib/validations/auth"

const INPUT_BASE = "flex h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1"
const INPUT_NORMAL = `${INPUT_BASE} border-input focus-visible:ring-ring`
const INPUT_ERROR = `${INPUT_BASE} border-destructive focus-visible:ring-destructive`

export default function LoginPage() {
    const { login, user, isLoading: authLoading } = useAuth()
    const router = useRouter()

    const [email, setEmail] = useState("")
    const [password, setPassword] = useState("")
    const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
    const [error, setError] = useState("")
    const [isLoading, setIsLoading] = useState(false)
    const [showResend, setShowResend] = useState(false)

    useEffect(() => {
        if (!authLoading && user) {
            router.replace("/dashboard")
        }
    }, [user, authLoading, router])

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault()
        setError("")
        setFieldErrors({})

        // Client-side validation
        const result = loginSchema.safeParse({ email, password })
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
            await login({ email, password })
            router.push("/dashboard")
        } catch (err: any) {
            const errorMessage = err.message || "Échec de la connexion. Veuillez vérifier vos identifiants."
            setError(errorMessage)
            // Check if error is about unactivated account
            if (errorMessage.toLowerCase().includes("activ") || errorMessage.toLowerCase().includes("verif")) {
                setShowResend(true)
            } else {
                setShowResend(false)
            }
        } finally {
            setIsLoading(false)
        }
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
            <div className="w-full max-w-md space-y-6 rounded-xl border border-border bg-card p-6 shadow-sm sm:p-8">
                <div className="flex justify-center">
                    <Link href="/" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                        ← Retour à l'accueil
                    </Link>
                </div>
                <div className="space-y-2 text-center">
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">Bon retour !</h1>
                    <p className="text-sm text-muted-foreground">
                        Entrez vos identifiants pour accéder à votre compte.
                    </p>
                </div>

                {error && (
                    <div className="rounded-md bg-destructive/15 p-3 text-sm text-destructive">
                        <p>{error}</p>
                        {showResend && (
                            <div className="mt-3">
                                <Link
                                    href={`/verify-email-sent?email=${encodeURIComponent(email)}`}
                                    className="text-sm underline hover:no-underline"
                                >
                                    Demander un nouvel email d'activation
                                </Link>
                            </div>
                        )}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div className="space-y-2">
                        <label className={`text-sm font-medium leading-none ${fieldErrors.email ? 'text-destructive' : ''}`} htmlFor="email">
                            Adresse e-mail
                        </label>
                        <input
                            id="email"
                            type="email"
                            placeholder="vous@exemple.com"
                            value={email}
                            onChange={(e) => {
                                setEmail(e.target.value)
                                if (fieldErrors.email) setFieldErrors((prev) => { const n = { ...prev }; delete n.email; return n })
                            }}
                            className={fieldErrors.email ? INPUT_ERROR : INPUT_NORMAL}
                        />
                        {fieldErrors.email && (
                            <p className="text-xs text-destructive">{fieldErrors.email}</p>
                        )}
                    </div>
                    <div className="space-y-2">
                        <div className="flex items-center justify-between">
                            <label className={`text-sm font-medium leading-none ${fieldErrors.password ? 'text-destructive' : ''}`} htmlFor="password">
                                Mot de passe
                            </label>
                            <Link href="/forgot-password" className="text-xs text-primary hover:underline">
                                Mot de passe oublié ?
                            </Link>
                        </div>
                        <input
                            id="password"
                            type="password"
                            value={password}
                            onChange={(e) => {
                                setPassword(e.target.value)
                                if (fieldErrors.password) setFieldErrors((prev) => { const n = { ...prev }; delete n.password; return n })
                            }}
                            className={fieldErrors.password ? INPUT_ERROR : INPUT_NORMAL}
                        />
                        {fieldErrors.password && (
                            <p className="text-xs text-destructive">{fieldErrors.password}</p>
                        )}
                    </div>
                    <Button type="submit" className="w-full" disabled={isLoading}>
                        {isLoading ? (
                            <span className="flex items-center gap-2">
                                <span className="h-4 w-4 animate-spin rounded-full border-2 border-primary-foreground border-t-transparent"></span>
                                Connexion en cours...
                            </span>
                        ) : (
                            "Se connecter"
                        )}
                    </Button>
                </form>

                <div className="text-center text-sm text-muted-foreground">
                    Vous n'avez pas de compte ?{" "}
                    <Link href="/register" className="text-primary hover:underline">
                        S'inscrire
                    </Link>
                </div>
            </div>
        </div>
    )
}
