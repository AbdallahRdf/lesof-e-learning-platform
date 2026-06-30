"use client"

import Link from 'next/link'
import { useState } from 'react'
import { useRouter } from 'next/navigation'
import { Bell, User, ChevronDown, LogOut, LayoutDashboard, Settings } from 'lucide-react'
import { Button, buttonVariants } from '@/components/ui/button'
import { ThemeToggle } from '@/components/theme-toggle'
import { useAuth } from '@/contexts/auth-context'

export function Header() {
    const { user, logout, isLoading } = useAuth()
    const router = useRouter()
    const [isDropdownOpen, setIsDropdownOpen] = useState(false)

    return (
        <header className="sticky top-0 z-50 w-full border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
            <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <Link href="/" className="flex items-center gap-2 font-bold text-foreground">
                    <span className="text-xl">CERES</span>
                    <span className="text-xl text-accent">Académie</span>
                </Link>

                <nav className="hidden gap-8 md:flex">
                    {user && (
                        <Link
                            href={user.role === 'admin' ? '/admin/dashboard' : '/dashboard'}
                            className="text-sm text-muted-foreground transition-colors hover:text-foreground"
                        >
                            Tableau de bord
                        </Link>
                    )}
                    <Link
                        href="/courses"
                        className="text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Cours
                    </Link>
                    <Link
                        href="/contests"
                        className="text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Concours
                    </Link>
                    <Link
                        href="/"
                        className="text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        À propos
                    </Link>
                </nav>

                <div className="flex items-center gap-4">
                    <ThemeToggle />
                    {user && (
                        <Button variant="ghost" size="icon" className="hidden sm:inline-flex">
                            <Bell className="h-5 w-5" />
                        </Button>
                    )}

                    {!isLoading && !user && (
                        <>
                            <Link href="/login" className={buttonVariants({ variant: "ghost", size: "sm" })}>
                                Se connecter
                            </Link>
                            <Link href="/register" className={`${buttonVariants({ size: "sm" })} hidden sm:inline-flex`}>
                                S'inscrire
                            </Link>
                        </>
                    )}

                    {!isLoading && user && (
                        <div className="relative">
                            <Button
                                variant="ghost"
                                className="flex items-center gap-2 pl-2 pr-1"
                                onClick={() => setIsDropdownOpen(!isDropdownOpen)}
                            >
                                <div className="flex h-8 w-8 items-center justify-center rounded-full bg-primary/10 text-primary overflow-hidden">
                                    {user.avatar_url ? (
                                        <img
                                            src={user.avatar_url}
                                            alt="Avatar"
                                            className="h-full w-full object-cover"
                                        />
                                    ) : user.first_name ? (
                                        user.first_name.charAt(0).toUpperCase()
                                    ) : (
                                        <User className="h-4 w-4" />
                                    )}
                                </div>
                                <ChevronDown className="h-4 w-4 text-muted-foreground" />
                            </Button>

                            {isDropdownOpen && (
                                <>
                                    <div 
                                        className="fixed inset-0 z-40" 
                                        onClick={() => setIsDropdownOpen(false)}
                                    ></div>
                                    <div className="absolute right-0 top-full mt-2 w-56 rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-md z-50 animate-in fade-in zoom-in-95">
                                        <div className="px-2 py-1.5 text-sm font-medium border-b border-border mb-1">
                                            {user.first_name} {user.last_name}
                                            <p className="text-xs text-muted-foreground font-normal truncate mt-0.5">{user.email}</p>
                                        </div>
                                        
                                        {user.role === 'admin' ? (
                                            <Link 
                                                href="/admin/dashboard" 
                                                className="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm transition-colors hover:bg-accent hover:text-accent-foreground"
                                                onClick={() => setIsDropdownOpen(false)}
                                            >
                                                <LayoutDashboard className="h-4 w-4" />
                                                Tableau de bord Admin
                                            </Link>
                                        ) : (
                                            <Link 
                                                href="/dashboard" 
                                                className="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm transition-colors hover:bg-accent hover:text-accent-foreground"
                                                onClick={() => setIsDropdownOpen(false)}
                                            >
                                                <LayoutDashboard className="h-4 w-4" />
                                                Tableau de bord
                                            </Link>
                                        )}
                                        
                                        <Link 
                                            href="/profile" 
                                            className="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm transition-colors hover:bg-accent hover:text-accent-foreground"
                                            onClick={() => setIsDropdownOpen(false)}
                                        >
                                            <Settings className="h-4 w-4" />
                                            Profil
                                        </Link>
                                        
                                        <div className="h-px bg-border my-1" />
                                        
                                        <button
                                            onClick={async () => {
                                                setIsDropdownOpen(false)
                                                await logout()
                                                router.push('/')
                                            }}
                                            className="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm text-destructive transition-colors hover:bg-destructive/10"
                                        >
                                            <LogOut className="h-4 w-4" />
                                            Se déconnecter
                                        </button>
                                    </div>
                                </>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </header>
    )
}
