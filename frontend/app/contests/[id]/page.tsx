'use client'

import Link from 'next/link'
import { Header } from '@/components/header'
import { Footer } from '@/components/footer'
import { Button } from '@/components/ui/button'
import { ChevronRight, Clock, HelpCircle, Zap } from 'lucide-react'

const contestData = {
    1: {
        title: 'CONCOURS MÉDECINE BLANC #1',
        badge: 'GRATUIT',
        description: 'Évaluez vos connaissances en anatomie, biologie cellulaire et biochimie dans des conditions strictes de concours. Ce test est conçu pour simuler la pression réelle des examens d\'entrée.',
        questions: 120,
        duration: '180 min',
        maxPoints: 240,
        instructions: [
            'Temps Limité',
            'Une fois le test démarré, le chronomètre ne peut pas être mis en pause. Assurez-vous d\'avoir 180 minutes devant vous.',
            'Point Négatif',
            'Chaque mauvaise réponse entraîne une pénalité de -1 point. Une absence de réponse vaut 0 point.',
            'Intégrité',
            'Le changement d\'onglet ou la fermeture de la fenêtre sera enregistré et pourra invalider votre score.'
        ],
        subjects: ['ANATOMIE', 'BIOCHIMIE', 'PHYSIOLOGIE'],
        attempts: [
            {
                date: '12 JANVIER 2024',
                score: '142/240',
                percentile: 'Top 15%',
                details: 'Détails'
            }
        ]
    }
}

export default function ContestDetailPage({ params }: { params: { id: string } }) {
    const contest = contestData[Number(params.id) as keyof typeof contestData] || contestData[1]

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <Header />
            <main className="flex-1">
                <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    <div className="mb-8 flex items-center gap-2 text-sm text-muted-foreground">
                        <Link href="/contests" className="hover:text-foreground">
                            CONCOURS
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-foreground font-semibold">{contest.title}</span>
                    </div>

                    <div className="grid gap-8 lg:grid-cols-3">
                        {/* Main Content */}
                        <div className="lg:col-span-2">
                            <div className="mb-8">
                                <div className="mb-4 inline-block bg-accent/10 text-accent px-3 py-1 rounded-full text-sm font-semibold">
                                    {contest.badge}
                                </div>
                                <h1 className="text-4xl font-bold text-foreground mb-4 italic">{contest.title}</h1>
                                <p className="text-lg text-muted-foreground">{contest.description}</p>
                            </div>

                            {/* Contest Instructions */}
                            <div className="mb-12">
                                <h2 className="text-2xl font-bold text-foreground mb-6">INSTRUCTIONS DU CONCOURS</h2>
                                <div className="space-y-4">
                                    {contest.instructions.map((instruction, i) => (
                                        <div key={i} className="flex gap-4">
                                            <div className="flex-1">
                                                <p className="font-bold text-foreground mb-1">{instruction}</p>
                                                {i < contest.instructions.length - 1 && i % 2 === 0 && (
                                                    <p className="text-muted-foreground text-sm">{contest.instructions[i + 1]}</p>
                                                )}
                                            </div>
                                            {i % 2 === 0 && (
                                                <Zap className="h-5 w-5 text-muted-foreground flex-shrink-0 mt-1" />
                                            )}
                                        </div>
                                    ))}
                                </div>
                            </div>

                            {/* Attempt History */}
                            <div className="mb-12">
                                <h2 className="text-2xl font-bold text-foreground mb-6">HISTORIQUE DES CONCOURS</h2>
                                <div className="border border-border rounded-lg overflow-hidden">
                                    <div className="grid grid-cols-4 gap-4 p-6 bg-muted text-sm font-semibold text-muted-foreground">
                                        <div>DATE</div>
                                        <div>SCORE</div>
                                        <div>PERCENTILE</div>
                                        <div>ACTION</div>
                                    </div>
                                    {contest.attempts.map((attempt, i) => (
                                        <div key={i} className="grid grid-cols-4 gap-4 p-6 border-t border-border text-sm">
                                            <div className="font-semibold text-foreground">{attempt.date}</div>
                                            <div className="font-semibold text-foreground">{attempt.score}</div>
                                            <div className="text-accent font-semibold">{attempt.percentile}</div>
                                            <Link href="#" className="text-accent hover:underline">
                                                {attempt.details}
                                            </Link>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>

                        {/* Sidebar */}
                        <div className="lg:col-span-1">
                            <div className="rounded-lg border border-border bg-primary text-primary-foreground p-8 sticky top-20">
                                <div className="mb-8">
                                    <p className="text-sm font-semibold mb-3">DÉTAILS DE L&apos;ÉPREUVE</p>
                                    <div className="space-y-4">
                                        <div>
                                            <p className="text-sm opacity-75 mb-1">QUESTIONS</p>
                                            <p className="text-2xl font-bold">{contest.questions}</p>
                                        </div>
                                        <div>
                                            <p className="text-sm opacity-75 mb-1">DURÉE</p>
                                            <p className="text-2xl font-bold">{contest.duration}m</p>
                                        </div>
                                        <div>
                                            <p className="text-sm opacity-75 mb-1">POINTS MAX</p>
                                            <p className="text-2xl font-bold">{contest.maxPoints}</p>
                                        </div>
                                    </div>
                                </div>

                                <Button className="w-full mb-4 bg-accent text-accent-foreground hover:bg-accent/90 font-semibold">
                                    DÉMARRER LE CONCOURS
                                </Button>

                                <div className="border-t border-white/20 pt-6">
                                    <p className="text-sm font-semibold mb-3">SUJETS ABORDÉS</p>
                                    <div className="flex flex-wrap gap-2">
                                        {contest.subjects.map((subject, i) => (
                                            <span key={i} className="text-xs font-semibold bg-white/10 px-3 py-1 rounded-full">
                                                {subject}
                                            </span>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
            <Footer />
        </div>
    )
}
