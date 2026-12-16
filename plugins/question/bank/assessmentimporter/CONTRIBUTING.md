# Contributing

Develop in a feature branch from `main` and use Conventional Commits. Run the Moodle PHPUnit suite for `qbank_assessmentimporter`, the end-to-end smoke test on a disposable site, and Moodle's coding-standard checks. Add fixtures for new interpretation or rendering behavior. Test the normal teacher flow with both PostgreSQL and MariaDB before a public release.

Keep Moodle-specific authorization, File API integration and XML import here. Keep document processing in Assessment Engine. Update English and Brazilian Portuguese strings together. Preserve the explicit approval step and keep generated HTML confined to the fixed renderer.
