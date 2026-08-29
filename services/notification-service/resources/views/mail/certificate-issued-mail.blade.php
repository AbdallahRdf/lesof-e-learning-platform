<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat Obtenu</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', sans-serif;
            background-color: #f8fafc;
        }

        .container {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
        }

        .content {
            padding: 32px;
        }

        .card {
            background-color: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        }

        .header {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            padding: 40px 32px;
            color: white;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.025em;
        }

        .header p {
            margin: 8px 0 0;
            font-size: 16px;
            opacity: 0.9;
        }

        .body {
            padding: 32px;
        }

        .body p {
            margin: 0 0 16px;
            font-size: 16px;
            line-height: 1.6;
            color: #334155;
        }

        .body strong {
            color: #1e293b;
        }

        .certificate-card {
            margin: 24px 0;
            padding: 32px;
            border-radius: 16px;
            border: 2px solid #e2e8f0;
            background: linear-gradient(145deg, #f8fafc, #e2e8f0);
            text-align: center;
        }

        .certificate-card h2 {
            margin: 0 0 8px;
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
        }

        .certificate-info {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin: 16px 0;
            display: block;
        }

        .certificate-info p {
            margin: 4px 0;
            font-size: 14px;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .certificate-info span {
            display: block;
            font-size: 18px;
            font-weight: 600;
            color: #0f172a;
        }

        .footer {
            padding: 32px;
            text-align: center;
            background-color: #f1f5f9;
        }

        .footer p {
            margin: 8px 0 0;
            font-size: 14px;
            color: #64748b;
        }

        .button-wrapper {
            margin: 32px 0;
            text-align: center;
        }

        .button {
            display: inline-block;
            padding: 14px 36px;
            background: #6366f1;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 16px;
        }

        @media (max-width: 600px) {
            .content {
                padding: 16px;
            }

            .header {
                padding: 24px 16px;
            }

            .body,
            .certificate-card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="content">
            <div class="card">
                <div class="header">
                    <h1>🎉 Félicitations !</h1>
                    <p>Votre réussite est confirmée</p>
                </div>

                <div class="body">
                    <p>Bonjour <strong>{{ $fullName }}</strong>,</p>

                    <p>Nous avons le plaisir de vous informer que vous avez terminé avec succès la formation :
                        <strong>"{{ $courseTitle }}"</strong>.
                    </p>

                    <div class="certificate-card">
                        <h2>Certificat de Réussite</h2>

                        <div class="certificate-info">
                            <p>Nom de la formation</p>
                            <span>{{ $courseTitle }}</span>
                        </div>

                        <div class="certificate-info">
                            <p>Étudiant</p>
                            <span>{{ $fullName }}</span>
                        </div>
                    </div>

                    <p>Votre travail acharné et votre dévouement ont porté leurs fruits. Ce certificat témoigne de votre
                        engagement envers votre développement professionnel.</p>

                    <p>Vous pouvez dès maintenant télécharger votre certificat pour le partager avec votre réseau et
                        valoriser vos nouvelles compétences.</p>
                </div>

                <div class="button-wrapper">
                    <a href="{{ $downloadUrl }}" class="button" target="_blank">Télécharger mon certificat</a>
                </div>

                <div class="footer">
                    <p>Merci de faire partie de notre communauté d'apprentissage.</p>
                    <p>Nous vous souhaitons beaucoup de succès dans la suite de votre parcours !</p>
                    <p style="margin-top: 16px; font-weight: 600;">Cordialement,<br>L'équipe LESOF Académie</p>
                </div>
            </div>
        </div>
    </div>
</body>

</html>