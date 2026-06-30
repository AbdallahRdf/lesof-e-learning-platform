'use client'

import Link from 'next/link'
import { Header } from '@/components/header'
import { Footer } from '@/components/footer'
import { Button } from '@/components/ui/button'
import { Clock, Loader2 } from 'lucide-react'
import { useState, useEffect } from 'react'
import { getCourses } from '@/lib/api'

interface Course {
    id: string
    title: string
    slug: string
    summary: string
    image_path: string | null
    is_premium: boolean
    price: number
    tags: string[]
    enrollment?: {
        id: string
        type: string
    }
}

export default function CoursesPage() {
    const [courses, setCourses] = useState<Course[]>([])
    const [isLoading, setIsLoading] = useState(true)
    const [searchQuery, setSearchQuery] = useState('')
    const [selectedTag, setSelectedTag] = useState<string | null>(null)

    useEffect(() => {
        const fetchCourses = async () => {
            try {
                const response = await getCourses({ per_page: 50 })
                setCourses(response.data || [])
            } catch (error) {
                console.error('Failed to fetch courses:', error)
            } finally {
                setIsLoading(false)
            }
        }
        fetchCourses()
    }, [])

    const filteredCourses = courses.filter(course => {
        const matchesSearch = searchQuery === '' ||
            course.title.toLowerCase().includes(searchQuery.toLowerCase()) ||
            course.summary.toLowerCase().includes(searchQuery.toLowerCase())
        const matchesTag = selectedTag === null ||
            course.tags.includes(selectedTag)
        return matchesSearch && matchesTag
    })

    const allTags = Array.from(new Set(courses.flatMap(c => c.tags)))

    const getBadgeInfo = (course: Course) => {
        if (!course.is_premium && course.price === 0) {
            return { text: 'Gratuit', color: 'bg-blue-100 text-blue-800' }
        } else if (course.is_premium) {
            return { text: 'Premium', color: 'bg-gray-100 text-gray-800' }
        }
        return { text: `${course.price} MAD`, color: 'bg-green-100 text-green-800' }
    }

    return (
        <div className="flex min-h-screen flex-col bg-background">
            <Header />
            <main className="flex-1">
                <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                    <div className="mb-12">
                        <h1 className="text-4xl font-bold text-foreground mb-2">Catalogue des cours</h1>
                        <p className="text-muted-foreground">Explorez nos programmes pour progresser dans votre carrière</p>
                    </div>

                    <div className="mb-8 flex flex-wrap gap-4">
                        <input
                            type="text"
                            placeholder="Rechercher un cours..."
                            value={searchQuery}
                            onChange={(e) => setSearchQuery(e.target.value)}
                            className="flex h-9 w-full max-w-sm rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                        />
                        {allTags.map(tag => (
                            <Button
                                key={tag}
                                variant={selectedTag === tag ? "default" : "outline"}
                                size="sm"
                                onClick={() => setSelectedTag(selectedTag === tag ? null : tag)}
                            >
                                {tag}
                            </Button>
                        ))}
                        {selectedTag && (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => setSelectedTag(null)}
                            >
                                Effacer
                            </Button>
                        )}
                    </div>

                    {isLoading ? (
                        <div className="flex justify-center py-12">
                            <Loader2 className="h-8 w-8 animate-spin text-primary" />
                        </div>
                    ) : filteredCourses.length === 0 ? (
                        <div className="text-center py-12 text-muted-foreground">
                            Aucun cours trouvé
                        </div>
                    ) : (
                        <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                            {filteredCourses.map((course) => {
                                const badge = getBadgeInfo(course)
                                return (
                                    <Link key={course.id} href={`/courses/${course.slug}`}>
                                        <div className="group overflow-hidden rounded-lg border border-border bg-card transition-all hover:border-accent hover:shadow-lg">
                                            <div className="relative overflow-hidden bg-muted h-48">
                                                {course.image_path ? (
                                                    <img
                                                        src={course.image_path}
                                                        alt={course.title}
                                                        className="h-full w-full object-cover transition-transform group-hover:scale-105"
                                                    />
                                                ) : (
                                                    <div className="h-full w-full flex items-center justify-center bg-primary/10">
                                                        <span className="text-4xl font-bold text-primary">{course.title.charAt(0)}</span>
                                                    </div>
                                                )}
                                                <div className="absolute top-3 right-3 flex gap-2">
                                                    <div className={`px-3 py-1 rounded-full text-xs font-semibold ${badge.color}`}>
                                                        {badge.text}
                                                    </div>
                                                    {course.enrollment && (
                                                        <div className="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                            Inscrit
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                            <div className="p-4">
                                                <h3 className="font-bold text-foreground mb-2 line-clamp-2">{course.title}</h3>
                                                <p className="text-sm text-muted-foreground mb-3 line-clamp-2">{course.summary}</p>
                                                <div className="flex items-center justify-between">
                                                    <span className="font-semibold text-foreground">{badge.text}</span>
                                                    <Button size="sm" variant="default" className="gap-2">
                                                        Voir détails
                                                    </Button>
                                                </div>
                                            </div>
                                        </div>
                                    </Link>
                                )
                            })}
                        </div>
                    )}
                </div>
            </main>
            <Footer />
        </div>
    )
}
