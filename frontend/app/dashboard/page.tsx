'use client'

import Link from 'next/link'
import { Header } from '@/components/header'
import { Footer } from '@/components/footer'
import { Button } from '@/components/ui/button'
import { ChevronRight, Award, TrendingUp, BookOpen } from 'lucide-react'

export default function DashboardPage() {
    const userStats = {
        name: 'John Doe',
        email: 'john@example.com',
        ongoingCourses: 3,
        completedCertificates: 12,
        averageProgress: 68,
        averageScore: 87
    }

    const ongoingCourses = [
        {
            id: 1,
            title: 'Les Maîtrises de Python',
            badge: 'Essai Gratuit',
            progress: 70,
            duration: '2/6h',
            hours: '6 Heures',
            image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=400&h=250&fit=crop'
        },
        {
            id: 2,
            title: 'Les essentiels de développement web',
            badge: 'Premium',
            progress: 70,
            duration: '2/6h',
            hours: '12 Heures',
            image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400&h=250&fit=crop'
        },
        {
            id: 3,
            title: 'Les essentiels de Python',
            badge: 'Gratuit',
            progress: 30,
            duration: '3/6h',
            hours: '12 Heures',
            image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=400&h=250&fit=crop'
        }
    ]

    const contests = [
        {
            id: 1,
            title: 'QCM Structures de Données',
            badge: 'GRATUIT',
            subject: 'Informatique',
            questions: 40,
            time: '60m',
            lastScore: '10%'
        },
        {
            id: 2,
            title: 'Concours Ingénierie Blanc #4',
            badge: 'PREMIUM',
            subject: 'Ingénierie',
            questions: 150,
            time: '200m',
            lastScore: '80%'
        }
    ]

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <Header />
            <main className="flex-1">
                <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    {/* Profile Section */}
                    <div className="mb-8 flex items-center justify-between">
                        <div>
                            <p className="text-sm text-muted-foreground mb-2">Bienvenue,</p>
                            <h1 className="text-3xl font-bold text-foreground">{userStats.name}</h1>
                            <p className="text-muted-foreground">{userStats.email}</p>
                        </div>
                        <Button variant="outline">Modifier le profil</Button>
                    </div>

                    {/* Stats Grid */}
                    <div className="grid gap-6 mb-12 md:grid-cols-4">
                        <div className="rounded-lg border border-border bg-card p-6">
                            <p className="text-sm text-muted-foreground mb-2">Progression</p>
                            <div className="flex items-baseline gap-2">
                                <span className="text-3xl font-bold text-foreground">50%</span>
                            </div>
                            <p className="text-xs text-muted-foreground mt-2">À cours en cours</p>
                        </div>

                        <div className="rounded-lg border border-border bg-card p-6">
                            <p className="text-sm text-muted-foreground mb-2">Points moyens</p>
                            <div className="flex items-baseline gap-2">
                                <span className="text-3xl font-bold text-foreground">90%</span>
                            </div>
                            <p className="text-xs text-muted-foreground mt-2">Basé sur 5 tests</p>
                        </div>

                        <div className="rounded-lg border border-border bg-card p-6">
                            <p className="text-sm text-muted-foreground mb-2">Certificats obtenus</p>
                            <div className="flex items-baseline gap-2">
                                <span className="text-3xl font-bold text-foreground">12</span>
                            </div>
                            <Link href="#" className="text-xs text-accent hover:underline mt-2 block">
                                Voir tout
                            </Link>
                        </div>

                        <div className="rounded-lg border border-border bg-primary text-primary-foreground p-6">
                            <div className="flex items-center justify-center h-full">
                                <div className="text-center">
                                    <Award className="h-12 w-12 mx-auto mb-2" />
                                    <p className="font-semibold">8</p>
                                    <p className="text-xs opacity-90">Certificats obtenus</p>
                                    <Link href="#" className="text-xs font-semibold mt-2 hover:underline block">
                                        Voir tout
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>

                    {/* Ongoing Courses */}
                    <div className="mb-12">
                        <div className="flex items-center justify-between mb-6">
                            <h2 className="text-2xl font-bold text-foreground">Vos Cours en cours</h2>
                            <Link href="/certificates" className="text-accent hover:underline flex items-center gap-1">
                                Voir tout <ChevronRight className="h-4 w-4" />
                            </Link>
                        </div>

                        <div className="grid gap-6 md:grid-cols-3">
                            {ongoingCourses.map((course) => (
                                <Link key={course.id} href={`/certificates/${course.id}`}>
                                    <div className="group rounded-lg border border-border bg-card overflow-hidden hover:border-accent transition-all hover:shadow-lg">
                                        <div className="relative overflow-hidden h-32 bg-muted">
                                            <img
                                                src={course.image}
                                                alt={course.title}
                                                className="h-full w-full object-cover group-hover:scale-105 transition-transform"
                                            />
                                            <div className="absolute inset-0 bg-black/30 group-hover:bg-black/40 transition-colors" />
                                            <div className="absolute top-3 left-3 bg-blue-100 text-blue-800 text-xs font-semibold px-2 py-1 rounded">
                                                {course.badge}
                                            </div>
                                        </div>
                                        <div className="p-4">
                                            <h3 className="font-bold text-foreground mb-2 line-clamp-2">{course.title}</h3>
                                            <div className="space-y-3">
                                                <div>
                                                    <div className="flex items-center justify-between text-xs text-muted-foreground mb-1">
                                                        <span>Progression</span>
                                                        <span>{course.progress}%</span>
                                                    </div>
                                                    <div className="h-2 bg-muted rounded-full overflow-hidden">
                                                        <div
                                                            className="h-full bg-accent transition-all"
                                                            style={{ width: `${course.progress}%` }}
                                                        />
                                                    </div>
                                                </div>
                                                <div className="flex items-center justify-between text-xs text-muted-foreground">
                                                    <span className="flex items-center gap-1">
                                                        <BookOpen className="h-3 w-3" />
                                                        {course.duration}
                                                    </span>
                                                    <Button size="sm" variant="ghost">
                                                        Continuer
                                                    </Button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>

                    {/* Contests & Tests */}
                    <div>
                        <div className="flex items-center justify-between mb-6">
                            <h2 className="text-2xl font-bold text-foreground">Vos Concours & Tests</h2>
                            <Link href="/contests" className="text-accent hover:underline flex items-center gap-1">
                                Voir tout <ChevronRight className="h-4 w-4" />
                            </Link>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            {contests.map((contest) => (
                                <Link key={contest.id} href={`/contests/${contest.id}`}>
                                    <div className="rounded-lg border border-border bg-card p-6 hover:border-accent transition-all hover:shadow-lg">
                                        <div className="flex items-start justify-between mb-4">
                                            <div>
                                                <h3 className="font-bold text-foreground mb-1">{contest.title}</h3>
                                                <p className="text-sm text-muted-foreground">{contest.subject}</p>
                                            </div>
                                            <span className={`text-xs font-semibold px-3 py-1 rounded-full ${contest.badge === 'GRATUIT'
                                                ? 'bg-green-100 text-green-800'
                                                : 'bg-gray-100 text-gray-800'
                                                }`}>
                                                {contest.badge}
                                            </span>
                                        </div>

                                        <div className="flex items-center justify-between text-sm text-muted-foreground mb-4">
                                            <span className="flex items-center gap-2">
                                                <TrendingUp className="h-4 w-4" />
                                                {contest.questions} questions
                                            </span>
                                            <span>{contest.time}</span>
                                        </div>

                                        <div className="flex items-center justify-between">
                                            <span className="text-sm">
                                                <span className="text-muted-foreground">Dernier score: </span>
                                                <span className="font-semibold text-foreground">{contest.lastScore}</span>
                                            </span>
                                            <Button size="sm" variant="default">
                                                Démarrer le test
                                            </Button>
                                        </div>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                </div>
            </main>
            <Footer />
        </div>
    )
}
