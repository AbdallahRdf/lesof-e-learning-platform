import { Button } from '@/components/ui/button'
import { ArrowRight } from 'lucide-react'

export function Hero() {
    return (
        <section className="relative overflow-hidden bg-gradient-to-br from-background via-background to-background px-4 py-20 sm:px-6 sm:py-32 lg:px-8">
            <div className="mx-auto max-w-7xl">
                <div className="grid gap-12 lg:grid-cols-2 lg:gap-8 lg:items-center">
                    {/* Left content */}
                    <div className="flex flex-col gap-8">
                        {/* Badge */}
                        <div className="inline-flex w-fit items-center gap-2 rounded-full border border-accent/20 bg-accent/5 px-4 py-2">
                            <div className="h-2 w-2 rounded-full bg-accent" />
                            <span className="text-xs font-medium uppercase tracking-wide text-accent">
                                Plateforme de Certification
                            </span>
                        </div>

                        {/* Main headline */}
                        <div className="space-y-4">
                            <h1 className="text-balance text-5xl font-bold leading-tight tracking-tight text-foreground md:text-6xl">
                                <span>Apprenez.</span>
                                <br />
                                <span>Certifiez.</span>
                                <br />
                                <span className="text-accent">Évoluez.</span>
                            </h1>
                        </div>

                        {/* Description */}
                        <p className="text-balance text-lg text-muted-foreground max-w-md leading-relaxed">
                            Une plateforme complète pour se former, obtenir des certifications professionnelles et progresser dans votre carrière.
                        </p>

                        {/* CTA Buttons */}
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <Button size="lg" className="gap-2">
                                Commencer maintenant
                                <ArrowRight className="h-4 w-4" />
                            </Button>
                            <Button size="lg" variant="outline">
                                Voir les cours
                            </Button>
                        </div>
                    </div>

                    {/* Right side - Dashboard preview */}
                    <div className="relative h-96 rounded-lg border border-border bg-muted overflow-hidden shadow-lg">
                        <div className="absolute inset-0 bg-gradient-to-br from-accent/10 to-transparent" />
                        <div className="absolute inset-0 flex flex-col p-4 sm:p-6">
                            {/* Mock dashboard header */}
                            <div className="rounded bg-primary/10 h-2 w-1/3 mb-6" />

                            {/* Stats section */}
                            <div className="grid grid-cols-2 gap-3 mb-6">
                                <div className="rounded-lg bg-card border border-border p-4">
                                    <div className="text-2xl font-bold text-accent">70%</div>
                                    <div className="text-xs text-muted-foreground mt-1">Progression</div>
                                </div>
                                <div className="rounded-lg bg-card border border-border p-4">
                                    <div className="text-2xl font-bold text-accent">3</div>
                                    <div className="text-xs text-muted-foreground mt-1">En cours</div>
                                </div>
                            </div>

                            {/* Mock course item */}
                            <div className="rounded-lg bg-card border border-border p-3">
                                <div className="flex items-start gap-3">
                                    <div className="h-10 w-10 rounded-lg bg-primary/20 flex-shrink-0" />
                                    <div className="flex-1 min-w-0">
                                        <div className="h-2 w-full bg-muted rounded mb-2" />
                                        <div className="h-2 w-3/4 bg-muted rounded" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    )
}
