'use client'

import Link from 'next/link'
import { Header } from '@/components/header'
import { Footer } from '@/components/footer'
import { Button } from '@/components/ui/button'
import { ChevronRight, CheckCircle2, Clock, BookOpen } from 'lucide-react'
import { useState } from 'react'

const courseData = {
    1: {
        title: 'LES ESSENTIELS DE PYTHON 1',
        badge: 'GRATUIT',
        hours: '22 heures de contenu',
        description: 'Maîtrisez les fondements du langage le plus populaire au monde. De la syntaxe de base à la manipulation de données complexes, préparez-vous à la certification officielle.',
        fullDescription: 'Ce cours est conçu comme une immersion totale dans l\'univers de la programmation moderne. Loin des tutoriels théoriques, nous avons structuré ce parcours autour de la compréhension logique et de la résolution de problèmes concrets.',
        isPremium: false,
        modules: [
            {
                id: 1,
                title: 'Introduction & Environnement',
                lessons: [
                    { title: 'Installation et Configuration (VS Code)', duration: '12:00' },
                    { title: 'Syntaxe de Base et Variables', duration: '10:30' }
                ]
            },
            {
                id: 2,
                title: 'Contrôle de Flux & Logique Booléenne',
                lessons: []
            },
            {
                id: 3,
                title: 'Collections & Manipulation de Données',
                lessons: []
            },
            {
                id: 4,
                title: 'Fonctions & Modularité',
                lessons: []
            },
            {
                id: 5,
                title: 'Evaluation finale',
                lessons: []
            }
        ],
        learnings: [
            'Concevoir des algorithmes robustes utilisant la logique Pythonique.',
            'Automatiser des tâches répétitives avec des scripts performants.',
            'Gérer les structures de données complexes (Listes, Dictionnaires).',
            'Préparation directe pour la certification PCEP (Certified Entry-Level Python Programmer). Oui vous soyez étudiant en ingénierie, analyste de données ou un passionné d\'automatisation, cette formation vous donne les outils pour transformer vos idées en code propre et efficace.'
        ],
        included: [
            'Certificat Officiel CERES',
            'Accès illimité à la formation',
            'Supports de cours PDF'
        ],
        prerequisites: [
            'AUCUN NIVEAU PRÉALABLE À RÉGUÈS',
            'UN ORDINATEUR (WINDOWS/MAC/LINUX)'
        ]
    }
}

export default function CertificateDetailPage({ params }: { params: { id: string } }) {
    const [expandedModule, setExpandedModule] = useState<number>(1)
    const course = courseData[Number(params.id) as keyof typeof courseData] || courseData[1]

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <Header />
            <main className="flex-1">
                <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    <div className="mb-8 flex items-center gap-2 text-sm text-muted-foreground">
                        <Link href="/certificates" className="hover:text-foreground">
                            CERTIFICATS
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-foreground font-semibold">{course.title}</span>
                    </div>

                    <div className="grid gap-8 lg:grid-cols-3">
                        {/* Main Content */}
                        <div className="lg:col-span-2">
                            <div className="mb-8">
                                <div className="mb-4 inline-block bg-accent/10 text-accent px-3 py-1 rounded-full text-sm font-semibold">
                                    {course.badge}
                                </div>
                                <h1 className="text-4xl font-bold text-foreground mb-4">{course.title}</h1>
                                <p className="text-lg text-muted-foreground mb-2">{course.description}</p>
                                <div className="flex items-center gap-4 text-sm text-muted-foreground">
                                    <span className="flex items-center gap-2">
                                        <Clock className="h-4 w-4" />
                                        {course.hours}
                                    </span>
                                </div>
                            </div>

                            {/* About Section */}
                            <div className="mb-12">
                                <h2 className="text-2xl font-bold text-foreground mb-4">À PROPOS DE CE COURS</h2>
                                <p className="text-muted-foreground mb-4">{course.fullDescription}</p>
                                <p className="text-muted-foreground mb-4">
                                    La programmation couvre l\'intégralité des concepts fondamentaux exigés pour la certification PCEP (Certified Entry-Level Python Programmer). Oui vous soyez étudiant en ingénierie, analyste de données ou un passionné d\'automatisation, cette formation vous donne les outils pour transformer vos idées en code propre et efficace.
                                </p>
                            </div>

                            {/* What You'll Learn */}
                            <div className="mb-12">
                                <h2 className="text-2xl font-bold text-foreground mb-4">CE QUE VOUS APPRENDREZ</h2>
                                <div className="grid gap-4 md:grid-cols-2">
                                    {course.learnings.map((learning, i) => (
                                        <div key={i} className="flex gap-3">
                                            <CheckCircle2 className="h-5 w-5 text-accent flex-shrink-0 mt-0.5" />
                                            <p className="text-muted-foreground">{learning}</p>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            {/* Curriculum */}
                            <div className="mb-12">
                                <h2 className="text-2xl font-bold text-foreground mb-4">PROGRAMME DÉTAILLÉ</h2>
                                <div className="space-y-2">
                                    {course.modules.map((module, index) => (
                                        <div
                                            key={module.id}
                                            className={`border rounded-lg overflow-hidden transition-all ${expandedModule === index ? 'border-accent' : 'border-border'
                                                }`}
                                        >
                                            <button
                                                onClick={() => setExpandedModule(expandedModule === index ? -1 : index)}
                                                className="w-full px-6 py-4 flex items-center justify-between bg-card hover:bg-muted transition-colors"
                                            >
                                                <div className="flex items-center gap-3">
                                                    <span className="text-sm font-semibold text-muted-foreground">
                                                        MODULE {module.id}
                                                    </span>
                                                    <span className="font-bold text-foreground">{module.title}</span>
                                                </div>
                                                <ChevronRight
                                                    className={`h-5 w-5 transition-transform ${expandedModule === index ? 'rotate-90' : ''
                                                        }`}
                                                />
                                            </button>

                                            {expandedModule === index && module.lessons.length > 0 && (
                                                <div className="border-t border-border bg-muted/30">
                                                    {module.lessons.map((lesson, lessonIdx) => (
                                                        <div
                                                            key={lessonIdx}
                                                            className="px-6 py-3 flex items-center gap-3 border-b border-border last:border-0"
                                                        >
                                                            <BookOpen className="h-4 w-4 text-muted-foreground" />
                                                            <div className="flex-1">
                                                                <p className="text-sm font-medium text-foreground">{lesson.title}</p>
                                                            </div>
                                                            <span className="text-xs text-muted-foreground">{lesson.duration}</span>
                                                        </div>
                                                    ))}
                                                </div>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </div>

                        {/* Sidebar */}
                        <div className="lg:col-span-1">
                            <div className="rounded-lg border border-border bg-primary text-primary-foreground p-8 sticky top-20">
                                <div className="mb-6 w-24 h-32 bg-black/30 rounded-lg flex items-center justify-center">
                                    <span className="text-2xl font-bold">📜</span>
                                </div>

                                <div className="mb-6">
                                    <p className="text-sm font-semibold mb-2">ACCÈS À LA FORMATION</p>
                                    <p className="text-sm opacity-90">{course.badge}</p>
                                </div>

                                <Button className="w-full mb-4 bg-accent text-accent-foreground hover:bg-accent/90">
                                    S&apos;INSCRIRE AU COURS
                                </Button>

                                <div className="border-t border-white/20 pt-6 mb-6">
                                    <p className="text-sm font-semibold mb-3">INCLUS DANS LA FORMATION</p>
                                    <ul className="space-y-2">
                                        {course.included.map((item, i) => (
                                            <li key={i} className="flex items-start gap-2 text-sm">
                                                <CheckCircle2 className="h-4 w-4 flex-shrink-0 mt-0.5" />
                                                <span>{item}</span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>

                                <div className="border-t border-white/20 pt-6">
                                    <p className="text-sm font-semibold mb-3">PRÉREQUIS</p>
                                    <ul className="space-y-2">
                                        {course.prerequisites.map((item, i) => (
                                            <li key={i} className="text-sm opacity-90">
                                                • {item}
                                            </li>
                                        ))}
                                    </ul>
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
