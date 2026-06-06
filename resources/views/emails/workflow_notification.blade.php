<!doctype html>
<html lang="fr">
<head><meta charset="UTF-8"><title>{{ $title }}</title></head>
<body style="font-family: Arial, sans-serif; color:#111827;">
<h2>{{ $title }}</h2>
<p>{{ $messageBody }}</p>
<p><strong>Dossier :</strong> {{ $courtCase->case_number }}</p>
<p><strong>Objet :</strong> {{ $courtCase->subject }}</p>
<p><strong>Statut :</strong> {{ $courtCase->status_label ?? $courtCase->status }}</p>
</body>
</html>
