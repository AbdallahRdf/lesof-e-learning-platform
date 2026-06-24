import Link from 'next/link'
import { Bell, User } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { ThemeToggle } from '@/components/theme-toggle'

export function Header() {
    return (
        <header className="sticky top-0 z-50 w-full border-b border-border bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/60">
            <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <Link href="/" className="flex items-center gap-2 font-bold text-foreground">
                    <span className="text-xl">CERES</span>
                    <span className="text-xl text-accent">Académie</span>
                </Link>

                <nav className="hidden gap-8 md:flex">
                    <Link
                        href="/dashboard"
                        className="text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Tableau de bord
                    </Link>
                    <Link
                        href="/certificates"
                        className="text-sm text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Certificats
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
                    <Button variant="ghost" size="icon" className="hidden sm:inline-flex">
                        <Bell className="h-5 w-5" />
                    </Button>
                    <Button variant="ghost" size="icon">
                        <User className="h-5 w-5" />
                    </Button>
                    <Button size="sm" className="hidden sm:inline-flex">
                        Se connecter
                    </Button>
                </div>
            </div>
        </header>
    )
}
