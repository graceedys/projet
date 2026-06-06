SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

UPDATE court_cases
SET status = CASE
    WHEN status LIKE '%Dossier re%' THEN 'received'
    WHEN status LIKE '%Distribu%' THEN 'distributed'
    WHEN status LIKE '%juge rapporteur%' THEN 'reporting_judge_assigned'
    WHEN status LIKE '%Rapport finalis%' THEN 'instruction_in_progress'
    WHEN status LIKE '%Transmis au parquet%' THEN 'sent_to_prosecution'
    WHEN status LIKE '%Avis parquet finalis%' THEN 'prosecution_opinion_finalized'
    WHEN status LIKE '%Audience fix%' THEN 'hearing_scheduled'
    WHEN status LIKE '%cision rendue%' THEN 'decision_rendered'
    WHEN status LIKE '%signature%' THEN 'decision_signing'
    WHEN status LIKE '%Clotur%' OR status LIKE '%Clôtur%' THEN 'closed'
    ELSE status
END;

SET FOREIGN_KEY_CHECKS=1;