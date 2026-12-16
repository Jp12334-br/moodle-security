# Assessment Importer development

Moodle is pinned in `moodle/Dockerfile`. Preserve proctoring, exam_seb and sebsession and keep their migrations separate. Never read or display .env values in diagnostics. Add configuration examples only with empty or fictitious values.

The assessment plugin is `plugins/question/bank/assessmentimporter/`. Keep authorizations at the bank and course contexts, use Moodle Forms and File APIs, and import via the core XML importer. Changes to quiz creation should use Moodle Course and Quiz APIs. Keep explicit approval before import and create new quizzes hidden. Translate visible strings in both language files.

The independent interpreter is `services/assessment-engine/`. Treat all input and model output as untrusted, retain provenance, and keep regexes modular by language. Preserve the distinction between missing and ambiguous content. Keep provider output constrained to existing source IDs and review suggestions. Never send documents or images to a model by default. Add synthetic fixtures and keep `docs/assessment-importer/` synchronized. Follow Conventional Commits and avoid adding nested Git repositories.

Run engine pytest, Moodle PHP lint and Moodle integration tests when changing the import flow. Keep source release archives free of environment files, certificates, database exports or local artifacts.
