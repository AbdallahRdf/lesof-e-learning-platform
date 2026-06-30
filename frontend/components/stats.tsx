export function Stats() {
    const stats = [
        {
            value: '4200+',
            label: 'Apprenants',
            description: 'Étudiants actifs'
        },
        {
            value: '48',
            label: 'Cours',
            description: 'Programmes disponibles'
        },
        {
            value: '93%',
            label: 'Réussite',
            description: 'Taux de certification'
        }
    ]

    return (
        <section className="border-t border-border bg-background px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <div className="mx-auto max-w-7xl">
                <div className="grid grid-cols-1 gap-8 sm:grid-cols-3">
                    {stats.map((stat, index) => (
                        <div key={index} className="text-center">
                            <div className="text-4xl font-bold tracking-tight text-accent md:text-5xl">
                                {stat.value}
                            </div>
                            <div className="mt-2 text-lg font-semibold text-foreground">
                                {stat.label}
                            </div>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {stat.description}
                            </p>
                        </div>
                    ))}
                </div>
            </div>
        </section>
    )
}
