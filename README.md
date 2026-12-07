# Credit Transfer Management System

A Laravel portal developed for Final Year Project II at Raffles University. It supports provisional intake, evidence review, credit-transfer recommendations and awards, intake templates, personalised study plans, student progress and requests to move a module.

## Run locally

Install PHP 8.3 or later with Composer, PDO SQLite, SimpleXML, ZIP and mbstring. Use PDO PostgreSQL for PostgreSQL deployments. The checkout includes compiled front-end assets. Install Node.js and npm if you need to rebuild them.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan portal:create-admin
php artisan serve
```

Open the URL printed by Artisan. The seed command creates the system roles and status vocabulary. Provision accounts and enter approved programme, module, intake and policy records through the appropriate staff workspaces. For a clean demonstration, use the fictional examples linked below with a dedicated local database.

Searchable PDF extraction uses Poppler's `pdftotext`. If Poppler is unavailable, install the checked-in Python requirements in a separate environment and set `CURRICULUM_PDF_PYTHON` to that environment's interpreter in `.env`.

```sh
python3 -m venv .venv-pdf
.venv-pdf/bin/python -m pip install -r tools/requirements-curriculum.txt
```

Use `npm ci && npm run build` to rebuild the front end. Follow the [PostgreSQL deployment guide](docs/POSTGRESQL_DEPLOYMENT.md) for production configuration and data migration.

## Role workflow

- **System Administrator** maintains accounts, staff access, intake rotation and credit settings. The academic role and programme or faculty assignment determine staff access to cases.
- **Administration Officer** creates provisional cases, checks evidence and assigns transfer cases to academic staff. The officer records registration and payment at activation.
- **Programme Director** reviews assigned cases, checks the original transcript and syllabus against the receiving plan, records exemption recommendations and prepares or checks personalised plans. Staff with import permission review curriculum workbooks through **Academic Data Import** and inspect the resulting templates in **Intake templates**.
- **Dean** reviews cases and plans within the authorised faculty scope, records review decisions or returns drafts with review notes, and approves release where authorised.
- **Student** sees their own available plans, progress and notifications, and can request a module move from an eligible published plan.

The receiving plan follows the applicant's RU programme, admission cohort and intake group. Dates on the previous transcript describe the applicant's earlier qualification.

## Transcript and syllabus review

| Evidence | Supported extraction | Reviewer action |
| --- | --- | --- |
| Transcript CSV, Excel workbook or searchable PDF | Reads module codes, titles, original grades and credits from recognised table headings. It scans all Excel worksheets and flags repeated codes and missing credits or grades. | Compare the preview with the original and select the correct attempts before adding rows. |
| Syllabus Word document or searchable PDF | Reads labelled outline and learning-outcome sections from the verified upload. Common Word paragraph and table layouts are accepted. | Use **Extract syllabus excerpts** under the mapping's evidence section. Check the module code and excerpts. Enter missing passages manually. |
| Scanned tables and unlabelled syllabus prose | Text extraction requires machine-readable text with a recognisable structure. | Use the evidence preview to enter the original values or relevant excerpts. |

Keep original grades and credit units intact. Verify the institution, qualification, grading scale and each document's version. In a mapping, record the source references and the reason for the academic decision so another reviewer can trace it.

### A differently named module

Open the receiving plan that matches the case. Select **Evidence for equivalent-module suggestions**, enter the source outline and learning outcomes, and request candidates. The service compares the source against modules in that published plan. It returns up to five candidates based on shared words in titles, outlines and outcomes, equal original credits and an applicable approved precedent. Credit equality alone cannot generate a candidate.

The ranking uses word overlap, which divides shared unique words by the union of the two sets. The score weights the best title overlap at 20%, outline overlap at 30% and outcome overlap at 40%. Equal original credits add 10 points and an applicable precedent adds 100. A precedent must be current and match the institution, qualification, source module and receiving plan. The reviewer compares the approved syllabi for scope, depth and outcomes and records a recommendation, decline or request for clarification.

### Several modules for one receiving requirement

Add each original module as a separate source in the same mapping row. Keep every code, title, grade, grade scale and credit value. Add the relevant outline and outcome excerpts from each syllabus to the comparison fields. If a source document bundles several syllabi, copy the relevant sections from the originals. The suggestion shows the raw combined credits before policy conversion. A single-source precedent is inapplicable to the group.

At review, the application checks the combined converted credit budget, the receiving module credit cap, failing grades and reuse of any source component. The formal award workflow applies the configured programme or cohort policy, including passing grades, transfer category, excluded modules, applicable prior-study limits, total transfer limits and residency. Scope, depth and coverage still require academic review. Approved awards, published plans and confirmed university results have distinct roles in progression and credit accounting.

## Optional planning assistant

Extraction, candidate ranking, policy validation, scheduling and awards run without a language model. The FYP project did not train or fine-tune a model.

New installations created from `.env.example` use the Groq configuration below. Supply a private API key to enable live requests. Laravel owns the displayed wording and requires the response to contain each supplied identifier exactly once. It uses the default order when the key is missing, the provider is unavailable or the response is invalid. Transcript content and syllabus excerpts do not enter that request. See the [Qwen3-8B model card](https://huggingface.co/Qwen/Qwen3-8B).

### Connect Groq on its free plan

Use a [Groq API key](https://console.groq.com/keys) from a free-plan organisation and fill in `PLANNING_AI_API_KEY` in the application's private `.env`. The other settings are prefilled in `.env.example`. Groq lists Qwen 3.8 27B in its [free-plan rate limits](https://console.groq.com/docs/rate-limits).

```dotenv
LOCAL_PLANNING_AI=true
PLANNING_AI_DRIVER=hosted
PLANNING_AI_API_URL=https://api.groq.com/openai/v1/chat/completions
PLANNING_AI_API_KEY=
PLANNING_AI_API_MODEL=qwen/qwen3.8-27b
```

Set the token privately. Run `php artisan config:clear` and `php artisan portal:check-planning-ai` to confirm the hosted model responds. Hosted requests contain only fixed planning categories and generated identifiers. Transcript text, syllabus excerpts, student details, dates and staff notes stay in the portal. Other OpenAI-compatible providers can use their own HTTPS chat completions URL, key and model identifier.

The FYP2 demonstration copy completed a live Groq Free-plan check on 7 December 2026. The portal accepted the model’s ordering of two fictional categories. The [updated report](submission/FYP2_Report.pdf#page=125) records the test and the limits of the model’s role.

### Connect Qwen3-8B with Ollama

Install [Ollama](https://ollama.com/download) on the same machine as the portal. Open Ollama, or run `ollama serve` if you use the command line only. Then run `ollama pull qwen3:8b`. Set `LOCAL_PLANNING_AI=true` and `PLANNING_AI_DRIVER=ollama` in the portal's private `.env` and run:

```sh
php artisan config:clear
php artisan portal:check-planning-ai
```

The check exercises the portal's real inference request with two fictional facts. A successful check means the model responded and the portal validated the returned identifiers. The portal uses the default order if the service is unavailable. Model weights are installed locally through Ollama.

## Reproduce the evaluation

Use the [fictional evidence fixtures and their expected values](tests/Fixtures/document-evidence/) and the [focused test](tests/Feature/EvidenceDocumentBenchmarkTest.php). For an end-to-end practice case, see the [role walkthrough](docs/ROLE_REBUILD_CHANGES.md) and [fictional demo inputs](docs/demo-inputs/).

```sh
php artisan test --compact --filter='EvidenceDocumentBenchmarkTest|RoleRequirementsWorkflowTest|TranscriptReaderTest|StudyPlanBlockersTest'
```

The targeted checkout run passed **22 tests**, including hosted request validation and fallback checks. In the document benchmark, the parser recovered **15 of 15 transcript rows** and matched **60 of 60 expected fields** across five layouts, including a blank credit value. It matched **9 of 9 expected fields** across three labelled syllabi. The scanned table and unlabelled syllabus took the manual path. Both the renamed-module and combined-source examples ranked the expected target first in a fictional three-module catalogue. In the combined case, adding the second syllabus brought the shared learning-outcome vocabulary from 55% to 100% and the original credits from two to three. These results describe the included fixtures.

The full-suite comparison on PHP 8.5 with in-memory SQLite exposed existing failures outside the focused checks. The base checkout had 172 assertion failures and 12 test errors. The updated checkout had the same failing test identities, and the five added benchmark tests passed.

## Academic Hub companion services

Credit Transfer can run on its own. The [PLO Assessment System](companions/PLO/) and [standalone Study Plan Management app](companions/StudyPlan/) retain separate sign-ins and data stores.

- **PLO Assessment System.** Follow the companion README to install its dependencies and configure its MariaDB database. Give Credit Transfer a separate read-only source account and configure the appropriate `PLO_*` values in the portal. The administrator can run **Check PLO results** from the PLO status panel. Regular results and their verification status come from that source.
- **Study Plan Management.** Serve the companion's `public/` directory and configure its Supabase project using `public/config.example.js`. Configure `PLO_SYSTEM_URL` and `STUDY_PLAN_SYSTEM_URL` in the portal for the companion links.
- **Local startup checks.** Run `python3 tools/start-academic-hub.py --check` to check the service ports. Run it without `--check` to start prepared local services.

The example documents are fictional. Keep real student documents and database credentials in the private university environment.
