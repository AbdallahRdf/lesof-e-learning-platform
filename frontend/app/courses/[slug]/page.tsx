'use client'

import Link from 'next/link'
import { Header } from '@/components/header'
import { Footer } from '@/components/footer'
import { Button } from '@/components/ui/button'
import { ChevronRight, CheckCircle2, Clock, BookOpen, Loader2 } from 'lucide-react'
import { useState, useEffect } from 'react'
import { getCourse, enrollInCourse, unenrollFromCourse } from '@/lib/api'

interface Section {
    id: string
    title: string
    order_index: number
    lessons: Lesson[]
}

interface Lesson {
    id: string
    title: string
    order_index: number
}

interface Course {
    id: string
    title: string
    slug: string
    summary: string
    description: string
    image_path: string | null
    is_premium: boolean
    price: number
    tags: string[]
    sections: Section[]
    enrollment?: {
        id: string
        type: string
    }
}

export default function CourseDetailPage({ params }: { params: { slug: string } }) {
    const [expandedModule, setExpandedModule] = useState<number>(0)
    const [course, setCourse] = useState<Course | null>(null)
    const [isLoading, setIsLoading] = useState(true)
    const [isEnrolling, setIsEnrolling] = useState(false)

    useEffect(() => {
        const fetchCourse = async () => {
            try {
                const data = await getCourse(params.slug)
                setCourse(data)
            } catch (error) {
                console.error('Failed to fetch course:', error)
            } finally {
                setIsLoading(false)
            }
        }
        fetchCourse()
    }, [params.slug])

    const handleEnroll = async () => {
        if (!course) return
        setIsEnrolling(true)
        try {
            if (course.enrollment) {
                await unenrollFromCourse(course.enrollment.id)
                setCourse({ ...course, enrollment: undefined })
            } else {
                const enrollment = await enrollInCourse(course.slug)
                setCourse({ ...course, enrollment })
            }
        } catch (error) {
            console.error('Enrollment error:', error)
        } finally {
            setIsEnrolling(false)
        }
    }

    if (isLoading) {
        return (
            <div className="flex min-h-screen flex-col bg-background">
                <Header />
                <main className="flex-1 flex items-center justify-center">
                    <Loader2 className="h-8 w-8 animate-spin text-primary" />
                </main>
                <Footer />
            </div>
        )
    }

    if (!course) {
        return (
            <div className="flex min-h-screen flex-col bg-background">
                <Header />
                <main className="flex-1 flex items-center justify-center">
                    <p className="text-muted-foreground">Cours non trouvé</p>
                </main>
                <Footer />
            </div>
        )
    }

    const badgeInfo = course.is_premium
        ? { text: 'Premium', color: 'bg-gray-100 text-gray-800' }
        : course.price === 0
            ? { text: 'Gratuit', color: 'bg-blue-100 text-blue-800' }
            : { text: `${course.price} MAD`, color: 'bg-green-100 text-green-800' }

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <Header />
            <main className="flex-1">
                <div className="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    <div className="mb-8 flex items-center gap-2 text-sm text-muted-foreground">
                        <Link href="/courses" className="hover:text-foreground">
                            COURS
                        </Link>
                        <ChevronRight className="h-4 w-4" />
                        <span className="text-foreground font-semibold">{course.title}</span>
                    </div>

                    <div className="grid gap-8 lg:grid-cols-3">
                        {/* Main Content */}
                        <div className="lg:col-span-2">
                            <div className="mb-8">
                                <div className="mb-4 inline-block bg-accent/10 text-accent px-3 py-1 rounded-full text-sm font-semibold">
                                    {badgeInfo.text}
                                </div>
                                <h1 className="text-4xl font-bold text-foreground mb-4">{course.title}</h1>
                                <p className="text-lg text-muted-foreground mb-2">{course.summary}</p>
                                <div className="flex items-center gap-2 flex-wrap">
                                    {course.tags.map((tag) => (
                                        <span key={tag} className="text-xs bg-muted px-2 py-1 rounded">
                                            {tag}
                                        </span>
                                    ))}
                                </div>
                            </div>

                            {/* About Section */}
                            <div className="mb-12">
                                <h2 className="text-2xl font-bold text-foreground mb-4">À PROPOS DE CE COURS</h2>
                                <p className="text-muted-foreground">{course.description}</p>
                            </div>

                            {/* Curriculum */}
                            <div className="mb-12">
                                <h2 className="text-2xl font-bold text-foreground mb-4">PROGRAMME DÉTAILLÉ</h2>
                                <div className="space-y-2">
                                    {course.sections && course.sections.length > 0 ? (
                                        course.sections.map((section, index) => (
                                            <div
                                                key={section.id}
                                                className={`border rounded-lg overflow-hidden transition-all ${expandedModule === index ? 'border-accent' : 'border-border'
                                                    }`}
                                            >
                                                <button
                                                    onClick={() => setExpandedModule(expandedModule === index ? -1 : index)}
                                                    className="w-full px-6 py-4 flex items-center justify-between bg-card hover:bg-muted transition-colors"
                                                >
                                                    <div className="flex items-center gap-3">
                                                        <span className="text-sm font-semibold text-muted-foreground">
                                                            SECTION {index + 1}
                                                        </span>
                                                        <span className="font-bold text-foreground">{section.title}</span>
                                                    </div>
                                                    <ChevronRight
                                                        className={`h-5 w-5 transition-transform ${expandedModule === index ? 'rotate-90' : ''
                                                            }`}
                                                    />
                                                </button>

                                                {expandedModule === index && section.lessons && section.lessons.length > 0 && (
                                                    <div className="border-t border-border bg-muted/30">
                                                        {section.lessons.map((lesson) => (
                                                            <div
                                                                key={lesson.id}
                                                                className="px-6 py-3 flex items-center gap-3 border-b border-border last:border-0"
                                                            >
                                                                <BookOpen className="h-4 w-4 text-muted-foreground" />
                                                                <div className="flex-1">
                                                                    <p className="text-sm font-medium text-foreground">{lesson.title}</p>
                                                                </div>
                                                            </div>
                                                        ))}
                                                    </div>
                                                )}
                                            </div>
                                        ))
                                    ) : (
                                        <p className="text-muted-foreground">Aucun programme disponible pour le moment</p>
                                    )}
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
                                    <p className="text-sm opacity-90">{badgeInfo.text}</p>
                                </div>

                                <Button
                                    className="w-full mb-4 bg-accent text-accent-foreground hover:bg-accent/90"
                                    onClick={handleEnroll}
                                    disabled={isEnrolling}
                                >
                                    {isEnrolling ? (
                                        <span className="flex items-center gap-2">
                                            <Loader2 className="h-4 w-4 animate-spin" />
                                            {course.enrollment ? 'Désinscription...' : 'Inscription...'}
                                        </span>
                                    ) : course.enrollment ? (
                                        'SE DÉSINSCRIRE'
                                    ) : (
                                        'S\'INSCRIRE AU COURS'
                                    )}
                                </Button>

                                <div className="border-t border-white/20 pt-6 mb-6">
                                    <p className="text-sm font-semibold mb-3">INCLUS DANS LA FORMATION</p>
                                    <ul className="space-y-2">
                                        <li className="flex items-start gap-2 text-sm">
                                            <CheckCircle2 className="h-4 w-4 flex-shrink-0 mt-0.5" />
                                            <span>Certificat Officiel LESOF</span>
                                        </li>
                                        <li className="flex items-start gap-2 text-sm">
                                            <CheckCircle2 className="h-4 w-4 flex-shrink-0 mt-0.5" />
                                            <span>Accès illimité à la formation</span>
                                        </li>
                                        <li className="flex items-start gap-2 text-sm">
                                            <CheckCircle2 className="h-4 w-4 flex-shrink-0 mt-0.5" />
                                            <span>Supports de cours PDF</span>
                                        </li>
                                    </ul>
                                </div>

                                <div className="border-t border-white/20 pt-6">
                                    <p className="text-sm font-semibold mb-3">PRÉREQUIS</p>
                                    <ul className="space-y-2">
                                        <li className="text-sm opacity-90">
                                            • AUCUN NIVEAU PRÉALABLE REQUIS
                                        </li>
                                        <li className="text-sm opacity-90">
                                            • UN ORDINATEUR (WINDOWS/MAC/LINUX)
                                        </li>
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
