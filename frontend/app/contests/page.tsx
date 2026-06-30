'use client'

import Link from 'next/link'
import { Header } from '@/components/header'
import { Footer } from '@/components/footer'
import { Button } from '@/components/ui/button'
import { Clock, Users, TrendingUp } from 'lucide-react'
import { useState } from 'react'

const contests = [
    {
        id: 1,
        title: 'QCM Structures de Données',
        description: 'Évaluez vos bases en algorithmes et optimisation de listes.',
        badge: 'GRATUIT',
        badgeColor: 'bg-green-100 text-green-800',
        subject: 'Informatique',
        questions: 40,
        time: '60m',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: false
    },
    {
        id: 2,
        title: 'Concours Médecine Blanc #1',
        description: 'Simulation intensive couvrant l\'anatomie, la biologie et la biochimie en conditions strictes de concours.',
        badge: 'ESSAI GRATUIT',
        badgeColor: 'bg-blue-100 text-blue-800',
        subject: 'Médecine',
        questions: 120,
        time: '180m',
        image: 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&h=400&fit=crop',
        isPremium: false
    },
    {
        id: 3,
        title: 'Concours Ingénierie Blanc #4',
        description: 'Réservé aux membres Premium. Inclus des questions de logique...',
        badge: 'PREMIUM',
        badgeColor: 'bg-gray-100 text-gray-800',
        subject: 'Ingénierie',
        questions: 150,
        time: '200m',
        image: 'https://images.unsplash.com/photo-1581092160562-40fed08e5a5d?w=600&h=400&fit=crop',
        isPremium: true
    },
    {
        id: 4,
        title: 'Concours Médecine Blanc #1',
        description: 'Simulation intensive couvrant l\'anatomie, la biologie et la biochimie en conditions strictes de concours.',
        badge: 'ESSAI GRATUIT',
        badgeColor: 'bg-blue-100 text-blue-800',
        subject: 'Médecine',
        questions: 120,
        time: '180m',
        image: 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&h=400&fit=crop',
        isPremium: false
    },
    {
        id: 5,
        title: 'Concours Ingénierie Blanc #4',
        description: 'Réservé aux membres Premium. Inclus des questions de logique...',
        badge: 'PREMIUM',
        badgeColor: 'bg-gray-100 text-gray-800',
        subject: 'Ingénierie',
        questions: 150,
        time: '200m',
        image: 'https://images.unsplash.com/photo-1581092160562-40fed08e5a5d?w=600&h=400&fit=crop',
        isPremium: true
    },
    {
        id: 6,
        title: 'QCM Structures de Données',
        description: 'Évaluez vos bases en algorithmes et optimisation de listes.',
        badge: 'GRATUIT',
        badgeColor: 'bg-green-100 text-green-800',
        subject: 'Informatique',
        questions: 40,
        time: '60m',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: false
    },
    {
        id: 7,
        title: 'Concours Ingénierie Blanc #4',
        description: 'Réservé aux membres Premium. Inclus des questions de logique...',
        badge: 'PREMIUM',
        badgeColor: 'bg-gray-100 text-gray-800',
        subject: 'Ingénierie',
        questions: 150,
        time: '200m',
        image: 'https://images.unsplash.com/photo-1581092160562-40fed08e5a5d?w=600&h=400&fit=crop',
        isPremium: true
    },
    {
        id: 8,
        title: 'QCM Structures de Données',
        description: 'Évaluez vos bases en algorithmes et optimisation de listes.',
        badge: 'GRATUIT',
        badgeColor: 'bg-green-100 text-green-800',
        subject: 'Informatique',
        questions: 40,
        time: '60m',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: false
    },
    {
        id: 9,
        title: 'Concours Médecine Blanc #1',
        description: 'Simulation intensive couvrant l\'anatomie, la biologie et la biochimie en conditions strictes de concours.',
        badge: 'ESSAI GRATUIT',
        badgeColor: 'bg-blue-100 text-blue-800',
        subject: 'Médecine',
        questions: 120,
        time: '180m',
        image: 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&h=400&fit=crop',
        isPremium: false
    }
]

export default function ContestsPage() {
    const [selectedSubject, setSelectedSubject] = useState<string | null>(null)

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <Header />
            <main className="flex-1">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <div className="mb-12">
                        <h1 className="text-4xl font-bold text-foreground mb-2">Catalogue des concours</h1>
                        <p className="text-muted-foreground">Évaluez vos performances en conditions réelles.</p>
                    </div>

                    <div className="mb-8 flex flex-wrap gap-4">
                        <Button
                            variant="outline"
                            className="gap-2"
                        >
                            Filtrer & Trier
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setSelectedSubject(selectedSubject === 'python' ? null : 'python')}
                            className={selectedSubject === 'python' ? 'bg-accent text-accent-foreground' : ''}
                        >
                            Sujet
                        </Button>
                        <Button
                            variant="outline"
                        >
                            Accès
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setSelectedSubject(null)}
                        >
                            Filter Item
                        </Button>
                    </div>

                    <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        {contests.map((contest) => (
                            <Link key={contest.id} href={`/contests/${contest.id}`}>
                                <div className="group overflow-hidden rounded-lg border border-border bg-card transition-all hover:border-accent hover:shadow-lg h-full">
                                    <div className="relative overflow-hidden bg-muted h-40">
                                        <img
                                            src={contest.image}
                                            alt={contest.title}
                                            className="h-full w-full object-cover transition-transform group-hover:scale-105"
                                        />
                                        <div className={`absolute top-3 right-3 px-3 py-1 rounded-full text-xs font-semibold ${contest.badgeColor}`}>
                                            {contest.badge}
                                        </div>
                                    </div>
                                    <div className="p-4">
                                        <h3 className="font-bold text-foreground mb-2 line-clamp-2">{contest.title}</h3>
                                        <p className="text-sm text-muted-foreground mb-4 line-clamp-2">{contest.description}</p>
                                        <div className="grid grid-cols-3 gap-2 mb-4 text-xs">
                                            <div className="text-center">
                                                <p className="font-semibold text-foreground">{contest.subject}</p>
                                                <p className="text-muted-foreground">SUJET</p>
                                            </div>
                                            <div className="text-center">
                                                <p className="font-semibold text-foreground">{contest.questions}</p>
                                                <p className="text-muted-foreground">QUESTIONS</p>
                                            </div>
                                            <div className="text-center">
                                                <p className="font-semibold text-foreground">{contest.time}</p>
                                                <p className="text-muted-foreground">TEMPS</p>
                                            </div>
                                        </div>
                                        <Button size="sm" variant="default" className="w-full">
                                            {contest.isPremium ? 'Acheter maintenant' : 'Démarrer le test'}
                                        </Button>
                                    </div>
                                </div>
                            </Link>
                        ))}
                    </div>
                </div>
            </main>
            <Footer />
        </div>
    )
}
