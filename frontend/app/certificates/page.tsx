'use client'

import Link from 'next/link'
import { Header } from '@/components/header'
import { Footer } from '@/components/footer'
import { Button } from '@/components/ui/button'
import { Clock, Users } from 'lucide-react'
import { useState } from 'react'

const courses = [
    {
        id: 1,
        title: 'Les essentiels de Python',
        description: 'Apprenez les concepts fondamentaux de la programmation informatique et commencez à développer les compétences de codage.',
        price: 'GRATUIT',
        badge: 'Gratuit',
        badgeColor: 'bg-blue-100 text-blue-800',
        hours: '22 Heures',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: false,
        isFree: true
    },
    {
        id: 2,
        title: 'Les Maîtrises de Python',
        description: 'Apprenez les concepts fondamentaux de la programmation Python et commencez à développer les compétences de codage.',
        price: '119.99 MAD',
        badge: 'Essai Gratuit',
        badgeColor: 'bg-blue-100 text-blue-800',
        hours: '6 Heures',
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=600&h=400&fit=crop',
        isPremium: false,
        isFree: false
    },
    {
        id: 3,
        title: 'Les essentiels de développement web',
        description: 'Apercevez du cours. Ce cours ensemble des compétences très demandées, notamment la conception...',
        price: '89.99 MAD',
        badge: 'Premium',
        badgeColor: 'bg-gray-100 text-gray-800',
        hours: '12 Heures',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: true,
        isFree: false
    },
    {
        id: 4,
        title: 'Les essentiels de Python',
        description: 'Apprenez les concepts fondamentaux de la programmation informatique et commencez à développer les compétences de codage.',
        price: 'GRATUIT',
        badge: 'Gratuit',
        badgeColor: 'bg-blue-100 text-blue-800',
        hours: '22 Heures',
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=600&h=400&fit=crop',
        isPremium: false,
        isFree: true
    },
    {
        id: 5,
        title: 'Les Maîtrises de Python',
        description: 'Apprenez les concepts fondamentaux de la programmation Python et commencez à développer les compétences de codage.',
        price: '119.99 MAD',
        badge: 'Essai Gratuit',
        badgeColor: 'bg-blue-100 text-blue-800',
        hours: '6 Heures',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: false,
        isFree: false
    },
    {
        id: 6,
        title: 'Les essentiels de développement web',
        description: 'Apercevez du cours. Ce cours ensemble des compétences très demandées, notamment la conception...',
        price: '89.99 MAD',
        badge: 'Premium',
        badgeColor: 'bg-gray-100 text-gray-800',
        hours: '12 Heures',
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=600&h=400&fit=crop',
        isPremium: true,
        isFree: false
    },
    {
        id: 7,
        title: 'Les essentiels de Python',
        description: 'Apprenez les concepts fondamentaux de la programmation informatique et commencez à développer les compétences de codage.',
        price: 'GRATUIT',
        badge: 'Gratuit',
        badgeColor: 'bg-blue-100 text-blue-800',
        hours: '22 Heures',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: false,
        isFree: true
    },
    {
        id: 8,
        title: 'Les Maîtrises de Python',
        description: 'Apprenez les concepts fondamentaux de la programmation Python et commencez à développer les compétences de codage.',
        price: '119.99 MAD',
        badge: 'Essai Gratuit',
        badgeColor: 'bg-blue-100 text-blue-800',
        hours: '6 Heures',
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=600&h=400&fit=crop',
        isPremium: false,
        isFree: false
    },
    {
        id: 9,
        title: 'Les essentiels de développement web',
        description: 'Apercevez du cours. Ce cours ensemble des compétences très demandées, notamment la conception...',
        price: '89.99 MAD',
        badge: 'Premium',
        badgeColor: 'bg-gray-100 text-gray-800',
        hours: '12 Heures',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: true,
        isFree: false
    },
    {
        id: 10,
        title: 'Les essentiels de développement web',
        description: 'Apercevez du cours. Ce cours ensemble des compétences très demandées, notamment la conception...',
        price: '89.99 MAD',
        badge: 'Premium',
        badgeColor: 'bg-gray-100 text-gray-800',
        hours: '12 Heures',
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=600&h=400&fit=crop',
        isPremium: true,
        isFree: false
    },
    {
        id: 11,
        title: 'Les essentiels de Python',
        description: 'Apprenez les concepts fondamentaux de la programmation informatique et commencez à développer les compétences de codage.',
        price: 'GRATUIT',
        badge: 'Gratuit',
        badgeColor: 'bg-blue-100 text-blue-800',
        hours: '22 Heures',
        image: 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=600&h=400&fit=crop',
        isPremium: false,
        isFree: true
    },
    {
        id: 12,
        title: 'Les essentiels de développement web',
        description: 'Apercevez du cours. Ce cours ensemble des compétences très demandées, notamment la conception...',
        price: '89.99 MAD',
        badge: 'Premium',
        badgeColor: 'bg-gray-100 text-gray-800',
        hours: '12 Heures',
        image: 'https://images.unsplash.com/photo-1552664730-d307ca884978?w=600&h=400&fit=crop',
        isPremium: true,
        isFree: false
    },
]

export default function CertificatesPage() {
    const [selectedSubject, setSelectedSubject] = useState<string | null>(null)
    const [selectedLevel, setSelectedLevel] = useState<string | null>(null)

    const filteredCourses = courses.filter(course => {
        // Mock filtering - in real app, would filter by actual subject/level
        return true
    })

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
                        <Button
                            variant="outline"
                            className="gap-2"
                            onClick={() => setSelectedSubject(selectedSubject === 'all' ? null : 'all')}
                        >
                            Filtrer & Trier
                        </Button>
                        <Button
                            variant="outline"
                            className={selectedSubject === 'python' ? 'bg-accent text-accent-foreground' : ''}
                            onClick={() => setSelectedSubject(selectedSubject === 'python' ? null : 'python')}
                        >
                            Sujet
                        </Button>
                        <Button
                            variant="outline"
                            className={selectedLevel === 'beginner' ? 'bg-accent text-accent-foreground' : ''}
                            onClick={() => setSelectedLevel(selectedLevel === 'beginner' ? null : 'beginner')}
                        >
                            Accès
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => { setSelectedSubject(null); setSelectedLevel(null); }}
                        >
                            Filter Item
                        </Button>
                    </div>

                    <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                        {filteredCourses.map((course) => (
                            <Link key={course.id} href={`/certificates/${course.id}`}>
                                <div className="group overflow-hidden rounded-lg border border-border bg-card transition-all hover:border-accent hover:shadow-lg">
                                    <div className="relative overflow-hidden bg-muted h-48">
                                        <img
                                            src={course.image}
                                            alt={course.title}
                                            className="h-full w-full object-cover transition-transform group-hover:scale-105"
                                        />
                                        <div className={`absolute top-3 right-3 px-3 py-1 rounded-full text-xs font-semibold ${course.badgeColor}`}>
                                            {course.badge}
                                        </div>
                                    </div>
                                    <div className="p-4">
                                        <h3 className="font-bold text-foreground mb-2 line-clamp-2">{course.title}</h3>
                                        <p className="text-sm text-muted-foreground mb-3 line-clamp-2">{course.description}</p>
                                        <div className="flex items-center gap-4 text-xs text-muted-foreground mb-4">
                                            <span className="flex items-center gap-1">
                                                <Clock className="h-4 w-4" />
                                                {course.hours}
                                            </span>
                                        </div>
                                        <div className="flex items-center justify-between">
                                            <span className="font-semibold text-foreground">{course.price}</span>
                                            <Button size="sm" variant="default" className="gap-2">
                                                {course.isFree ? 'Commencer' : 'Acheter'}
                                            </Button>
                                        </div>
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
