"use client"

import { useSearchParams } from 'next/navigation'
import Link from 'next/link'
import { Button } from '@/components/ui/button'
import { useResendEmail } from '@/lib/hooks/useResendEmail'
import { CheckCircle2, Mail } from 'lucide-react'

export default function VerifyEmailSentPage() {
    const searchParams = useSearchParams()
    const email = searchParams.get('email') || ''
    const { resendStatus, resendError, cooldownRemaining, handleResendEmail } = useResendEmail()

    const handleResendClick = async () => {
        await handleResendEmail(email)
    }

    return (
        <div className="flex min-h-[80vh] items-center justify-center px-4 py-12">
            <div className="w-full max-w-md space-y-6 rounded-xl border border-border bg-card p-6 shadow-sm sm:p-8 text-center">
                <div className="flex justify-center">
                    <Link href="/" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                        ← Retour à l'accueil
                    </Link>
                </div>
                <div className="flex justify-center">
                    <div className="flex h-16 w-16 items-center justify-center rounded-full bg-primary/10">
                        <Mail className="h-8 w-8 text-primary" />
                    </div>
                </div>
                <div className="space-y-2">
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">Vérifiez votre boîte mail</h1>
                    <p className="text-sm text-muted-foreground">
                        Nous avons envoyé un lien d'activation à <strong>{email}</strong>.
                        Veuillez cliquer sur ce lien pour activer votre compte.
                    </p>
                </div>

                <div className="pt-4 space-y-4">
                    <Button
                        variant="outline"
                        className="w-full"
                        onClick={handleResendClick}
                        disabled={resendStatus === "loading" || cooldownRemaining > 0}
                    >
                        {resendStatus === "loading" ? (
                            <span className="flex items-center gap-2">
                                <span className="h-4 w-4 animate-spin rounded-full border-2 border-foreground border-t-transparent"></span>
                                Envoi en cours...
                            </span>
                        ) : cooldownRemaining > 0 ? (
                            `Renvoyer (${cooldownRemaining}s)`
                        ) : resendStatus === "success" ? (
                            <span className="flex items-center gap-2"><CheckCircle2 className="h-4 w-4" /> Email renvoyé</span>
                        ) : "Renvoyer l'email"}
                    </Button>

                    {resendStatus === "error" && (
                        <p className="text-xs text-destructive">{resendError}</p>
                    )}
                </div>
            </div>
        </div>
    )
}
