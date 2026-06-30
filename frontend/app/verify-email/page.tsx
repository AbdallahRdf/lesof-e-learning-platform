"use client"

import { useEffect, useState, Suspense } from 'react'
import { useSearchParams } from 'next/navigation'
import Link from 'next/link'
import { apiFetch } from '@/lib/api'
import { buttonVariants } from '@/components/ui/button'
import { CheckCircle2, XCircle, Loader2 } from 'lucide-react'

function VerifyEmailContent() {
    const searchParams = useSearchParams()
    const token = searchParams.get('token')

    const [status, setStatus] = useState<"loading" | "success" | "error">("loading")
    const [errorMessage, setErrorMessage] = useState("")

    useEffect(() => {
        if (!token) {
            setStatus("error")
            setErrorMessage("Le lien de vérification est invalide ou manquant.")
            return
        }

        const verifyToken = async () => {
            try {
                const res = await apiFetch(
                    '/auth/email-verifications', 
                    {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ token })
                    },
                    true
                )

                if (res.status === 204 || res.ok) {
                    setStatus("success")
                } else {
                    let message = "La vérification a échoué. Le lien est peut-être expiré ou déjà utilisé."
                    try {
                        const data = await res.json()
                        if (data.error?.message) {
                            message = data.error.message
                        }
                    } catch {
                        // 204 or empty body — ignore
                    }
                    setStatus("error")
                    setErrorMessage(message)
                }
            } catch {
                setStatus("error")
                setErrorMessage("Une erreur est survenue lors de la vérification de votre e-mail.")
            }
        }

        verifyToken()
    }, [token])

    return (
        <div className="flex min-h-[80vh] items-center justify-center px-4 py-12" suppressHydrationWarning>
            <div className="w-full max-w-md space-y-6 rounded-xl border border-border bg-card p-6 shadow-sm sm:p-8 text-center">
                <div className="flex justify-center">
                    <Link href="/" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                        ← Retour à l'accueil
                    </Link>
                </div>
                {status === "loading" && (
                    <>
                        <div className="flex justify-center">
                            <Loader2 className="h-12 w-12 animate-spin text-primary" />
                        </div>
                        <div className="space-y-2">
                            <h1 className="text-2xl font-bold tracking-tight text-foreground">Vérification en cours...</h1>
                            <p className="text-sm text-muted-foreground">
                                Veuillez patienter pendant que nous validons votre adresse e-mail.
                            </p>
                        </div>
                    </>
                )}

                {status === "success" && (
                    <>
                        <div className="flex justify-center">
                            <div className="flex h-16 w-16 items-center justify-center rounded-full bg-green-500/10">
                                <CheckCircle2 className="h-8 w-8 text-green-500" />
                            </div>
                        </div>
                        <div className="space-y-2">
                            <h1 className="text-2xl font-bold tracking-tight text-foreground">Email vérifié !</h1>
                            <p className="text-sm text-muted-foreground">
                                Votre compte est maintenant activé. Vous pouvez vous connecter pour y accéder.
                            </p>
                        </div>
                        <div className="pt-4">
                            <Link href="/login" className={buttonVariants({ className: "w-full" })}>
                                Se connecter
                            </Link>
                        </div>
                    </>
                )}

                {status === "error" && (
                    <>
                        <div className="flex justify-center">
                            <div className="flex h-16 w-16 items-center justify-center rounded-full bg-destructive/10">
                                <XCircle className="h-8 w-8 text-destructive" />
                            </div>
                        </div>
                        <div className="space-y-2">
                            <h1 className="text-2xl font-bold tracking-tight text-foreground">Échec de la vérification</h1>
                            <p className="text-sm text-muted-foreground">
                                {errorMessage}
                            </p>
                        </div>
                        <div className="pt-4 space-y-4">
                            <Link href="/register" className={buttonVariants({ className: "w-full" })}>
                                Créer un nouveau compte
                            </Link>
                            <div className="text-sm">
                                <Link href="/login" className="text-primary hover:underline">
                                    Aller à la page de connexion
                                </Link>
                            </div>
                        </div>
                    </>
                )}
            </div>
        </div>
    )
}

export default function VerifyEmailPage() {
    return (
        <Suspense fallback={
            <div className="flex min-h-[80vh] items-center justify-center">
                <Loader2 className="h-8 w-8 animate-spin text-primary" />
            </div>
        }>
            <VerifyEmailContent />
        </Suspense>
    )
}
