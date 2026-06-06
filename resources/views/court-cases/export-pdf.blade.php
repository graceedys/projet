<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $pageTitle }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { font-size: 18px; margin-bottom: 8px; }
        .meta { margin-bottom: 15px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 5px; vertical-align: top; }
        th { background: #eee; text-align: left; }
    </style>
</head>
<body>
    <h1>{{ $pageTitle }}</h1>
    <div class="meta">Généré le : {{ now()->format('d/m/Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th>N° dossier</th>
                <th>Registre</th>
                <th>Objet</th>
                <th>Demandeur</th>
                <th>Défendeur</th>
                <th>Chambre</th>
                <th>Juge</th>
                <th>Statut</th>
                <th>Échéance</th>
                <th>Délai</th>
                <th>Réception</th>
            </tr>
        </thead>

        <tbody>
            @foreach($rows as $case)
                <tr>
                    <td>{{ $case->case_number }}</td>
                    <td>{{ $case->registry_number }}</td>
                    <td>{{ $case->subject }}</td>
                    <td>{{ $case->parties->firstWhere('role', 'claimant')?->person?->display_name ?? '-' }}</td>
                    <td>{{ $case->parties->firstWhere('role', 'defendant')?->person?->display_name ?? '-' }}</td>
                    <td>{{ $case->chamber->name ?? '-' }}</td>
                    <td>{{ $case->reportingJudge->display_name ?? '-' }}</td>
                    <td>{{ $case->status_label }}</td>
                    <td>{{ optional($case->target_judgment_date)->format('d/m/Y') }}</td>
                    <td>{{ $case->deadline_status_label ?? '-' }}</td>
                    <td>{{ optional($case->received_at)->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>