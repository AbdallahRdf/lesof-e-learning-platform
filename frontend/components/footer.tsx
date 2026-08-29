import Link from 'next/link'
import { Mail, Phone, MapPin } from 'lucide-react'

export function Footer() {
    return (
        <footer className="border-t border-border bg-background px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <div className="mx-auto max-w-7xl">
                <div className="grid grid-cols-1 gap-8 md:grid-cols-4 mb-8">
                    {/* Brand */}
                    <div className="flex flex-col gap-4">
                        <div className="flex items-center gap-2 font-bold text-foreground">
                            <span>LESOF</span>
                            <span className="text-accent">Académie</span>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            Votre partenaire pour la formation et la certification professionnelle.
                        </p>
                        <div className="flex gap-4">
                            <Link href="#" className="text-muted-foreground hover:text-accent transition-colors">
                                <svg className="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z" /></svg>
                            </Link>
                            <Link href="#" className="text-muted-foreground hover:text-accent transition-colors">
                                <svg className="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M23.953 4.57a10 10 0 002.856-3.86 10 10 0 01-2.856.975c-1.014-.611-2.23-.994-3.493-.994 0 .04 0 .08 0 .12 0 4.41 3.314 8 7.426 8-1.014 0-2.06-.3-2.914-.9a3.999 3.999 0 113.627-5.82c.75.49 1.452 1.245 2.914 1.004" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" /></svg>
                            </Link>
                            <Link href="#" className="text-muted-foreground hover:text-accent transition-colors">
                                <svg className="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M20.447 20.452h-3.554v-5.569c0-1.328-.474-2.23-1.663-2.23-.906 0-1.445.608-1.681 1.198-.087.211-.109.505-.109.799v5.802h-3.554s.047-9.411 0-10.39h3.554v1.471c.429-.663 1.196-1.608 2.905-1.608 2.121 0 3.71 1.387 3.71 4.365v5.162zM5.337 9.433c-1.144 0-1.915-.759-1.915-1.71 0-.951.77-1.71 1.954-1.71 1.184 0 1.915.759 1.915 1.71 0 .951-.731 1.71-1.954 1.71zm1.581 10.019H3.757V9.043h3.161v10.409zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.225 0z" /></svg>
                            </Link>
                        </div>
                    </div>

                    {/* Accueil */}
                    <div className="flex flex-col gap-4">
                        <h3 className="font-semibold text-foreground">Accueil</h3>
                        <div className="flex flex-col gap-2">
                            <Link href="#" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                                Avantages
                            </Link>
                            <Link href="#" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                                Nos cours
                            </Link>
                            <Link href="#" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                                Nos témoignages
                            </Link>
                            <Link href="#" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                                Nos questions fréquentes
                            </Link>
                        </div>
                    </div>

                    {/* À propos de nous */}
                    <div className="flex flex-col gap-4">
                        <h3 className="font-semibold text-foreground">À propos de nous</h3>
                        <div className="flex flex-col gap-2">
                            <Link href="#" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                                Entreprise
                            </Link>
                            <Link href="#" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                                Réalisations
                            </Link>
                            <Link href="#" className="text-sm text-muted-foreground hover:text-foreground transition-colors">
                                Nos objectifs
                            </Link>
                        </div>
                    </div>

                    {/* Contact */}
                    <div className="flex flex-col gap-4">
                        <h3 className="font-semibold text-foreground">Contact</h3>
                        <div className="flex flex-col gap-3">
                            <a href="mailto:hello@lesof.com" className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground transition-colors">
                                <Mail className="h-4 w-4" />
                                hello@lesof.com
                            </a>
                            <a href="tel:+212918132309" className="flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground transition-colors">
                                <Phone className="h-4 w-4" />
                                +91 9181 23 2309
                            </a>
                            <div className="flex items-start gap-2 text-sm text-muted-foreground">
                                <MapPin className="h-4 w-4 flex-shrink-0 mt-0.5" />
                                <span>Quelque part dans le monde.</span>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Divider */}
                <div className="border-t border-border pt-8">
                    <p className="text-center text-sm text-muted-foreground">
                        © 2026 LESOF Académie. Tous droits réservés.
                    </p>
                </div>
            </div>
        </footer>
    )
}
