'use client'

import Link from 'next/link'
import { Header } from '@/components/header'
import { Footer } from '@/components/footer'
import { Button } from '@/components/ui/button'
import { ChevronRight, CheckCircle2, Circle, Lock, Play } from 'lucide-react'
import { useState } from 'react'

const courseProgressData = {
    1: {
        title: 'LES ESSENTIELS DE PYTHON 1',
        progress: 50,
        completedLessons: 12,
        totalLessons: 24,
        modules: [
            {
                id: 1,
                title: 'Introduction & Environnement',
                progress: 100,
                lessons: [
                    { id: 1, title: 'Installation et Configuration (VS Code)', duration: '12:00', completed: true },
                    { id: 2, title: 'Syntaxe de Base et Variables', duration: '10:30', completed: true }
                ]
            },
            {
                id: 2,
                title: 'Contrôle de Flux & Logique Booléenne',
                progress: 75,
                lessons: [
                    { id: 3, title: 'Les conditions If/Elif/Else', duration: '15:30', completed: true },
                    { id: 4, title: 'Boucles et Itération', duration: '12:00', completed: true },
                    { id: 5, title: 'Logique Booléenne avancée', duration: '08:45', completed: false }
                ]
            },
            {
                id: 3,
                title: 'Collections & Manipulation de Données',
                progress: 0,
                lessons: [
                    { id: 6, title: 'Listes et Tuples', duration: '14:00', completed: false },
                    { id: 7, title: 'Dictionnaires et Sets', duration: '12:30', completed: false },
                    { id: 8, title: 'Manipulation de chaînes', duration: '10:00', completed: false }
                ]
            },
            {
                id: 4,
                title: 'Fonctions & Modularité',
                progress: 0,
                lessons: [
                    { id: 9, title: 'Définition et appel de fonctions', duration: '13:00', completed: false },
                    { id: 10, title: 'Paramètres et retours', duration: '11:30', completed: false }
                ]
            },
            {
                id: 5,
                title: 'Evaluation finale',
                progress: 0,
                lessons: [
                    { id: 11, title: 'Examen final', duration: '60:00', completed: false }
                ]
            }
        ]
    }
}

export default function CourseProgressPage({ params }: { params: { id: string } }) {
    const course = courseProgressData[Number(params.id) as keyof typeof courseProgressData] || courseProgressData[1]
    const [expandedModule, setExpandedModule] = useState<number>(2)
    const [currentLessonId, setCurrentLessonId] = useState<number | null>(3)

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <Header />
            <main className="flex-1">
                <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    <div className="mb-8 flex items-center gap-2 text-sm text-muted-foreground">
                        <Link href="/dashboard" className="hover:text-foreground">
                            MON APPRENTISSAGE
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-foreground font-semibold">{course.title}</span>
                    </div>

                    <div className="grid gap-8 lg:grid-cols-3">
                        {/* Main Content */}
                        <div className="lg:col-span-2">
                            <div className="mb-8">
                                <h1 className="text-3xl font-bold text-foreground mb-4">{course.title}</h1>
                                <div className="flex items-center gap-4">
                                    <div className="flex-1">
                                        <div className="flex items-center justify-between text-sm mb-2">
                                            <span className="text-muted-foreground">Progression globale</span>
                                            <span className="font-semibold text-foreground">{course.progress}%</span>
                                        </div>
                                        <div className="h-3 bg-muted rounded-full overflow-hidden">
                                            <div
                                                className="h-full bg-accent transition-all"
                                                style={{ width: `${course.progress}%` }}
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* Curriculum */}
                            <div className="space-y-3">
                                {course.modules.map((module, index) => (
                                    <div key={module.id} className="border border-border rounded-lg overflow-hidden">
                                        <button
                                            onClick={() => setExpandedModule(expandedModule === index ? -1 : index)}
                                            className="w-full px-6 py-4 flex items-center justify-between bg-card hover:bg-muted transition-colors"
                                        >
                                            <div className="flex items-center gap-4 flex-1">
                                                <div className="relative h-8 w-8">
                                                    {module.progress === 100 ? (
                                                        <CheckCircle2 className="h-8 w-8 text-accent" />
                                                    ) : (
                                                        <Circle className="h-8 w-8 text-muted-foreground" />
                                                    )}
                                                </div>
                                                <div className="text-left">
                                                    <span className="text-sm font-semibold text-muted-foreground">
                                                        MODULE {module.id}
                                                    </span>
                                                    <span className="font-bold text-foreground ml-2">{module.title}</span>
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-4">
                                                <span className="text-sm font-semibold text-muted-foreground">{module.progress}%</span>
                                                <ChevronRight
                                                    className={`h-5 w-5 transition-transform ${expandedModule === index ? 'rotate-90' : ''
                                                        }`}
                                                />
                                            </div>
                                        </button>

                                        {expandedModule === index && (
                                            <div className="border-t border-border bg-muted/30">
                                                {module.lessons.map((lesson, lessonIdx) => (
                                                    <button
                                                        key={lesson.id}
                                                        onClick={() => setCurrentLessonId(lesson.id)}
                                                        className={`w-full px-6 py-3 flex items-center gap-3 border-b border-border last:border-0 text-left transition-colors ${currentLessonId === lesson.id ? 'bg-accent/10' : 'hover:bg-muted'
                                                            }`}
                                                    >
                                                        {lesson.completed ? (
                                                            <CheckCircle2 className="h-5 w-5 text-accent flex-shrink-0" />
                                                        ) : (
                                                            <div className="h-5 w-5 rounded-full border-2 border-muted-foreground flex-shrink-0" />
                                                        )}
                                                        <div className="flex-1">
                                                            <p className={`text-sm font-medium ${lesson.completed ? 'text-muted-foreground line-through' : 'text-foreground'
                                                                }`}>
                                                                {lesson.title}
                                                            </p>
                                                        </div>
                                                        <span className="text-xs text-muted-foreground">{lesson.duration}</span>
                                                    </button>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Sidebar - Video Player */}
                        <div className="lg:col-span-1">
                            <div className="sticky top-20 rounded-lg border border-border bg-card overflow-hidden">
                                <div className="bg-black aspect-video flex items-center justify-center mb-4">
                                    <Play className="h-12 w-12 text-white/50" />
                                </div>

                                <div className="p-6">
                                    <h3 className="font-bold text-foreground mb-2">Leçon actuellement en cours</h3>
                                    {currentLessonId && course.modules.flatMap(m => m.lessons).find(l => l.id === currentLessonId) && (
                                        <p className="text-sm text-muted-foreground mb-6">
                                            Les conditions If/Elif/Else - 15:30
                                        </p>
                                    )}

                                    <Button className="w-full mb-4 bg-accent text-accent-foreground hover:bg-accent/90 gap-2">
                                        <Play className="h-4 w-4" />
                                        Continuer la leçon
                                    </Button>

                                    <Button variant="outline" className="w-full">
                                        Marquer comme terminé
                                    </Button>

                                    <div className="border-t border-border mt-6 pt-6">
                                        <div className="text-sm">
                                            <div className="flex justify-between mb-3">
                                                <span className="text-muted-foreground">Leçons complétées</span>
                                                <span className="font-semibold text-foreground">{course.completedLessons}/{course.totalLessons}</span>
                                            </div>
                                            <div className="flex justify-between">
                                                <span className="text-muted-foreground">Temps restant</span>
                                                <span className="font-semibold text-foreground">~8h 30m</span>
                                            </div>
                                        </div>
                                    </div>

                                    <Button variant="ghost" className="w-full mt-6 text-muted-foreground hover:text-foreground">
                                        Quitter le cours
                                    </Button>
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
