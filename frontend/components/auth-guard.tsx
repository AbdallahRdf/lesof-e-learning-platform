"use client"

import { useAuth } from '@/contexts/auth-context'
import { useRouter, usePathname } from 'next/navigation'
import { useEffect, useState } from 'react'

export function AuthGuard({ children, requireRole }: { children: React.ReactNode, requireRole?: string }) {
    const { user, isLoading } = useAuth()
    const router = useRouter()
    const pathname = usePathname()
    const [isAuthorized, setIsAuthorized] = useState(false)

    useEffect(() => {
        if (isLoading) return

        if (!user) {
            router.replace(`/login?redirect=${encodeURIComponent(pathname)}`)
        } else if (requireRole && user.role !== requireRole) {
            router.replace('/')
        } else {
            setIsAuthorized(true)
        }
    }, [user, isLoading, router, pathname, requireRole])

    if (isLoading || !isAuthorized) {
        return (
            <div className="flex h-[50vh] w-full items-center justify-center">
                <div className="h-8 w-8 animate-spin rounded-full border-4 border-primary border-t-transparent"></div>
            </div>
        )
    }

    return <>{children}</>
}
