# Modèle de données – résumé

## Tables principales
- roles
- users
- chambers
- legal_matters
- procedure_types
- people
- court_cases
- case_parties
- case_documents
- hearings
- workflow_transitions
- audit_logs

## Relations clés
- `court_cases` appartient à une `chamber`, une `legal_matter`, un `procedure_type`
- `court_cases` référence un `reporting_judge_user_id` et un `prosecutor_user_id`
- `court_cases` possède plusieurs `case_parties`, `case_documents`, `hearings`, `workflow_transitions`, `audit_logs`
- `case_parties` référence une `person`

## Règles importantes
- `case_number` unique
- `status` piloté par enum
- historique workflow dans `workflow_transitions`
- audit générique dans `audit_logs`
