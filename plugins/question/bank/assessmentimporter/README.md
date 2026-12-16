# Importador de provas para o Moodle

Transforme uma avaliação em texto ou PDF em questões do banco e, se desejar, em um questionário oculto. O professor revisa os enunciados, os gabaritos, as imagens e as pontuações antes de aprovar a importação.

## Instalação e uso

Instale o plugin em `public/question/bank/assessmentimporter`, execute a atualização do Moodle e configure a URL e o token compartilhado com o [Assessment Engine](https://github.com/Jp12334-br/assessment-engine). Depois, abra o banco de questões do curso para importar uma avaliação.

Consulte os [guias do ambiente Moodle](https://github.com/Jp12334-br/moodle-security/tree/main/docs) para a instalação integrada e os testes.

## Referência técnica

Teachers can use **Import assessment** and **Export exam** on the quiz overview, the question editor, the existing quiz settings and the optional Exam SEB preparation page. Export downloads the quiz's fixed questions in slot order, with their quiz marks and answer keys, as Moodle XML.

Moodle question bank plugin for importing existing assessments. It accepts pasted text and PDFs in English or Brazilian Portuguese. Teachers review the interpreted questions, grading, and images before exporting Moodle XML, adding questions to a category, or creating a hidden quiz.

## Installation

Requires Moodle 5.2.4+ (core version 2026042004.04 or higher), PHP extensions cURL, Fileinfo, GD and XMLWriter, and the separate Assessment Engine 0.1 service with API schema 1.0.0. Obtain the engine source archive separately or use `services/assessment-engine/` in the integrated project. This plugin uses Moodle's bundled XML importer. Operate the engine on a private network, or use HTTPS across hosts. Install the engine and configure a shared random bearer token of at least 32 characters.

Unpack the `assessmentimporter` directory into `public/question/bank/`. Run the normal Moodle upgrade from Site administration or `php admin/cli/upgrade.php --non-interactive` from the Moodle application root. Set `ASSESSMENT_TOKEN` in PHP's process environment and `ASSESSMENT_ENGINE_URL` or the plugin's engine URL setting. AI suggestions are disabled in Moodle by default.

## Teacher workflow

Open a course question bank and select **Intelligent Assessment Importer** in the bank's action menu. Choose the language and provide one source. In the review, edit statements and options, select objective answers, and correct any scores. Each pending image must be placed via its token or explicitly discarded. Save to refresh previews. Select the destination category in the current bank, then export XML or confirm the import. Quizzes are created hidden. If the source marks are absent, the default is zero points. Questions imported into Moodle use the normal bank and activity ownership and retention rules.

## Updates and removal

Back up Moodle's database and dataroot before upgrading. Deploy a plugin and engine version whose API schema versions match and run the normal Moodle upgrade. To remove the plugin, use **Site administration → Plugins → Plugins overview** and remove its code as instructed by Moodle. Drafts use Moodle's user draft file area and cleanup process. Questions and quizzes follow the usual Moodle deletion workflow. Stop and remove the separate engine service when it is no longer used.

## Distribution

GNU GPL v3 or later. The optional AI provider is separate from the Moodle plugin and from deterministic interpretation. See [security](SECURITY.md), [contributing](CONTRIBUTING.md) and [release history](CHANGELOG.md).
