import { useState, useEffect } from 'react'
import { apiFetch } from '@/lib/api'

export function useResendEmail() {
    const [resendStatus, setResendStatus] = useState<"idle" | "loading" | "success" | "error">("idle")
    const [resendError, setResendError] = useState("")
    const [cooldownRemaining, setCooldownRemaining] = useState(0)

    // Cooldown timer for resend button
    useEffect(() => {
        if (cooldownRemaining > 0) {
            const timer = setTimeout(() => setCooldownRemaining(cooldownRemaining - 1), 1000)
            return () => clearTimeout(timer)
        }
    }, [cooldownRemaining])

    const handleResendEmail = async (email: string) => {
        setResendStatus("loading")
        setResendError("")
        try {
            const res = await apiFetch(
                '/auth/email-verifications',
                {
                    method: 'POST',
                    body: JSON.stringify({ email })
                },
                true)
            if (res.ok) {
                setResendStatus("success")
                setCooldownRemaining(60) // 1 minute cooldown
            } else if (res.status === 429) {
                setResendError("Veuillez patienter avant de demander un nouveau lien.")
                setResendStatus("error")
            } else if (res.status === 409) {
                setResendError("Cet e-mail est déjà vérifié. Vous pouvez vous connecter.")
                setResendStatus("error")
            } else {
                const data = await res.json().catch(() => ({}))
                setResendError(data.error?.message || "Une erreur est survenue lors de l'envoi.")
                setResendStatus("error")
            }
        } catch {
            setResendError("Impossible de contacter le serveur.")
            setResendStatus("error")
        }
    }

    const reset = () => {
        setResendStatus("idle")
        setResendError("")
        setCooldownRemaining(0)
    }

    return {
        resendStatus,
        resendError,
        cooldownRemaining,
        handleResendEmail,
        reset
    }
}
