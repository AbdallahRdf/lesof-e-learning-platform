"use client"

import { useState, useEffect } from "react"
import { useRouter } from "next/navigation"
import { useAuth } from "@/contexts/auth-context"
import { Button } from "@/components/ui/button"
import { updateProfile, getAvatarUploadUrl } from "@/lib/api"
import { Camera, Loader2 } from "lucide-react"

const INPUT_BASE = "flex h-9 w-full rounded-md border bg-transparent px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1"
const INPUT_NORMAL = `${INPUT_BASE} border-input focus-visible:ring-ring`
const INPUT_ERROR = `${INPUT_BASE} border-destructive focus-visible:ring-destructive`

export default function ProfilePage() {
    const { user, refreshProfile } = useAuth()
    const router = useRouter()

    const [formData, setFormData] = useState({
        first_name: "",
        last_name: "",
        phone: "",
    })

    const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
    const [isLoading, setIsLoading] = useState(false)
    const [isUploading, setIsUploading] = useState(false)
    const [saveSuccess, setSaveSuccess] = useState(false)

    useEffect(() => {
        if (!user) {
            router.replace("/login")
        } else {
            setFormData({
                first_name: user.first_name || "",
                last_name: user.last_name || "",
                phone: user.phone || "",
            })
        }
    }, [user, router])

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
        setSaveSuccess(false)

        setIsLoading(true)
        try {
            await updateProfile(user!.id, formData)
            await refreshProfile()
            setSaveSuccess(true)
            setTimeout(() => setSaveSuccess(false), 3000)
        } catch (err: any) {
            if (err.details) {
                const errs: Record<string, string> = {}
                for (const [key, messages] of Object.entries(err.details)) {
                    if (Array.isArray(messages) && messages.length > 0) {
                        errs[key] = messages[0] as string
                    }
                }
                setFieldErrors(errs)
            } else {
                setFieldErrors({ first_name: err.message || "Échec de la mise à jour." })
            }
        } finally {
            setIsLoading(false)
        }
    }

    const handleAvatarUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0]
        if (!file) return

        setIsUploading(true)
        try {
            const extension = file.name.split('.').pop()?.toLowerCase() || 'jpg'
            const { upload_url, path } = await getAvatarUploadUrl(extension)

            // Upload file to presigned URL
            const uploadResponse = await fetch(upload_url, {
                method: 'PUT',
                body: file,
            })

            if (!uploadResponse.ok) {
                throw new Error('Failed to upload avatar')
            }

            // Update profile with new avatar path
            await updateProfile(user!.id, { avatar_path: path })
            await refreshProfile()
        } catch (err) {
            console.error('Avatar upload failed:', err)
        } finally {
            setIsUploading(false)
        }
    }

    if (!user) {
        return (
            <div className="flex min-h-[80vh] items-center justify-center">
                <div className="h-8 w-8 animate-spin rounded-full border-4 border-primary border-t-transparent"></div>
            </div>
        )
    }

    return (
        <div className="flex min-h-[80vh] items-center justify-center px-4 py-12">
            <div className="w-full max-w-lg space-y-6 rounded-xl border border-border bg-card p-6 shadow-sm sm:p-8">
                <div className="space-y-2 text-center">
                    <h1 className="text-2xl font-bold tracking-tight text-foreground">Mon Profil</h1>
                    <p className="text-sm text-muted-foreground">
                        Gérez vos informations personnelles
                    </p>
                </div>

                {/* Avatar Section */}
                <div className="flex justify-center">
                    <div className="relative group">
                        <div className="h-24 w-24 rounded-full bg-primary/10 flex items-center justify-center overflow-hidden">
                            {user.avatar_url ? (
                                <img
                                    src={user.avatar_url}
                                    alt="Avatar"
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                <span className="text-3xl font-bold text-primary">
                                    {user.first_name?.charAt(0).toUpperCase() || user.email?.charAt(0).toUpperCase()}
                                </span>
                            )}
                        </div>
                        <label className="absolute inset-0 flex items-center justify-center bg-black/50 rounded-full opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                            <Camera className="h-6 w-6 text-white" />
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                onChange={handleAvatarUpload}
                                disabled={isUploading}
                                className="hidden"
                            />
                        </label>
                        {isUploading && (
                            <div className="absolute inset-0 flex items-center justify-center bg-black/50 rounded-full">
                                <Loader2 className="h-6 w-6 text-white animate-spin" />
                            </div>
                        )}
                    </div>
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
                        <label className="text-sm font-medium leading-none text-muted-foreground" htmlFor="email">
                            Adresse e-mail
                        </label>
                        <input
                            id="email"
                            type="email"
                            value={user.email || ""}
                            disabled
                            className={`${INPUT_BASE} border-input bg-muted cursor-not-allowed`}
                        />
                    </div>

                    {saveSuccess && (
                        <div className="rounded-md bg-green-500/15 p-3 text-sm text-green-500">
                            Profil mis à jour avec succès
                        </div>
                    )}

                    <Button type="submit" className="w-full" disabled={isLoading}>
                        {isLoading ? (
                            <span className="flex items-center gap-2">
                                <span className="h-4 w-4 animate-spin rounded-full border-2 border-primary-foreground border-t-transparent"></span>
                                Enregistrement...
                            </span>
                        ) : (
                            "Enregistrer les modifications"
                        )}
                    </Button>
                </form>
            </div>
        </div>
    )
}
