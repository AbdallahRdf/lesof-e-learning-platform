import { BookOpen, Award, Target, Users } from 'lucide-react'

export function Features() {
    const features = [
        {
            icon: BookOpen,
            title: 'Cours Complets',
            description: 'Accédez à une bibliothèque complète de cours couvrant la programmation, le développement web et plus encore.'
        },
        {
            icon: Award,
            title: 'Certifications Officielles',
            description: 'Obtenez des certifications reconnues qui valorisent votre profil professionnel et vos compétences.'
        },
        {
            icon: Target,
            title: 'Suivi de Progression',
            description: 'Suivez votre progression en temps réel avec des modules interactifs et des évaluations pratiques.'
        },
        {
            icon: Users,
            title: 'Communauté Active',
            description: 'Rejoignez une communauté d\'apprenants partageant les mêmes objectifs et entraidez-vous.'
        }
    ]

    return (
        <section className="bg-background px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <div className="mx-auto max-w-7xl">
                <div className="mb-12 text-center">
                    <h2 className="text-3xl font-bold tracking-tight text-foreground md:text-4xl">
                        Tout ce dont vous avez besoin pour réussir
                    </h2>
                    <p className="mt-4 text-lg text-muted-foreground">
                        Une plateforme complète pour votre apprentissage professionnel
                    </p>
                </div>

                <div className="grid grid-cols-1 gap-8 md:grid-cols-2">
                    {features.map((feature, index) => {
                        const Icon = feature.icon
                        return (
                            <div
                                key={index}
                                className="flex flex-col gap-4 rounded-lg border border-border bg-card p-6 transition-all hover:border-accent/50 hover:shadow-md"
                            >
                                <div className="flex h-12 w-12 items-center justify-center rounded-lg bg-accent/10">
                                    <Icon className="h-6 w-6 text-accent" />
                                </div>
                                <h3 className="text-lg font-semibold text-foreground">
                                    {feature.title}
                                </h3>
                                <p className="text-muted-foreground leading-relaxed">
                                    {feature.description}
                                </p>
                            </div>
                        )
                    })}
                </div>
            </div>
        </section>
    )
}
