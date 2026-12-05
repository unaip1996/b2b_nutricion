<div align="center">

# 🧠 NutriSupport AI

**B2B clinical decision-support platform for nutrition professionals, powered by Retrieval-Augmented Generation (RAG).**

[![CI](https://github.com/unaip1996/b2b_nutricion/actions/workflows/ci.yml/badge.svg)](https://github.com/unaip1996/b2b_nutricion/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-8.0-000000?logo=symfony&logoColor=white)
![Next.js](https://img.shields.io/badge/Next.js-16-000000?logo=nextdotjs&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16%20%2B%20pgvector-4169E1?logo=postgresql&logoColor=white)
![OpenAI](https://img.shields.io/badge/OpenAI-gpt--4o--mini-412991?logo=openai&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
[![License](https://img.shields.io/badge/License-Apache%202.0-blue.svg)](LICENSE)

[Live instance](http://2.28.76.81) · [API docs (Swagger)](http://2.28.76.81:8000/api/doc) · [Quick start](#-getting-started) · [Demo data](#-demo-data)

<img src="docs/screenshots/04-rag-result.jpg" alt="RAG orchestrator generating a 2000 kcal diet" width="900">

</div>

---

NutriSupport AI helps dietitians design **personalised diet plans** in seconds. Instead of letting a general-purpose LLM answer from memory, the platform **retrieves fragments of the clinical guidelines the professional has uploaded** and injects them, together with the patient's biometrics, allergies and pathologies, into a strict prompt. The model can only reason over that context, which reduces hallucinations and makes every proposal traceable. The professional always reviews, edits and validates the result before it is used.

> Bachelor's Thesis (TFG) in Computer Engineering — Universidad Internacional de La Rioja (UNIR).

## 📑 Table of contents

- [Features](#-features)
- [Screenshots](#-screenshots)
- [How the RAG engine works](#-how-the-rag-engine-works)
- [Architecture](#-architecture)
- [Tech stack](#-tech-stack)
- [Getting started](#-getting-started)
- [Demo data](#-demo-data)
- [Console commands](#-console-commands)
- [API reference](#-api-reference)
- [Roles and permissions](#-roles-and-permissions)
- [Testing and CI/CD](#-testing-and-cicd)
- [Project structure](#-project-structure)
- [Results](#-results)
- [Roadmap](#-roadmap)
- [Disclaimer](#%EF%B8%8F-disclaimer)
- [Author and license](#-author-and-license)

## ✨ Features

| Area | What it does |
|---|---|
| **Clinical knowledge base** | Upload medical guidelines as PDF. Text is extracted (native parsing, with Tesseract OCR fallback for scanned PDFs), split into overlapping chunks and vectorised with `text-embedding-3-small` into PostgreSQL + pgvector. |
| **RAG diet generation** | Select a patient, a kcal target, a date range and optional guidelines (macro split, number of meals, preferences). The engine retrieves the most relevant chunks and asks `gpt-4o-mini` (temperature 0, JSON Schema output) for a structured multi-day plan with a clinical justification. |
| **Human-in-the-loop editor** | Every generated plan can be reviewed and edited meal by meal (foods, quantities, units, times). The LLM's justification is kept read-only for traceability. |
| **Patient records** | CRUD of patients with biometrics, automatic BMI, allergies/intolerances, pathologies, nutritional goals and a weight / lean-mass history chart. |
| **Diet history** | Per-patient list of plans with server-side filtering by name, date, kcal and status (active / expired). |
| **Dashboard** | KPIs (patients, AI-generated diets, vectorised documents), recent RAG audit trail and treatment status chart. |
| **Security** | JWT authentication (LexikJWT, 12 h tokens), role-based access control (nutritionist / admin) and a global HTTP interceptor that logs out on `401`. |
| **Ops** | Fully containerised with Docker Compose, CI on every push and automatic deployment to a VPS on `main`. |

## 📸 Screenshots

| | |
|---|---|
| **Login**<br><img src="docs/screenshots/01-login.jpg" width="440"> | **Dashboard**<br><img src="docs/screenshots/02-dashboard.jpg" width="440"> |
| **RAG orchestrator**<br><img src="docs/screenshots/03-rag-orchestrator.jpg" width="440"> | **Generated proposal**<br><img src="docs/screenshots/04-rag-result.jpg" width="440"> |
| **Patient directory**<br><img src="docs/screenshots/05-patients.jpg" width="440"> | **Patient record**<br><img src="docs/screenshots/06-patient-record.jpg" width="440"> |
| **Biometric evolution**<br><img src="docs/screenshots/07-patient-evolution.jpg" width="440"> | **Clinical knowledge base**<br><img src="docs/screenshots/08-knowledge-base.jpg" width="440"> |
| **Diet history**<br><img src="docs/screenshots/09-diet-history.jpg" width="440"> | **Diet editor**<br><img src="docs/screenshots/10-diet-editor.jpg" width="440"> |
| **User management (admin)**<br><img src="docs/screenshots/11-users.jpg" width="440"> | **Edit user and roles (admin)**<br><img src="docs/screenshots/12-user-edit.jpg" width="440"> |
| **My profile**<br><img src="docs/screenshots/13-profile.jpg" width="440"> | |

## 🔎 How the RAG engine works

```mermaid
flowchart LR
    subgraph Ingestion["1 · Ingestion (POST /api/ingest)"]
        A[PDF guideline] --> B[Text extraction<br/>smalot/pdfparser → OCR fallback]
        B --> C[Chunking<br/>1,200 chars · 200 overlap]
        C --> D[Embeddings<br/>text-embedding-3-small · 1536 d]
        D --> E[(PostgreSQL<br/>pgvector)]
    end
    subgraph Generation["2 · Generation (POST /api/diets/generate)"]
        F[Patient profile<br/>+ kcal + guidelines] --> G[Query embedding]
        G --> H[Top-4 nearest chunks<br/>pgvector ordering]
        E -.-> H
        H --> I[Prompt: system rules +<br/>retrieved context + patient data]
        I --> J[gpt-4o-mini<br/>temperature 0 · JSON Schema]
        J --> K[DietaryPlan<br/>Plan → Day → Meal → Food]
    end
    K --> L[Nutritionist reviews,<br/>edits and validates]
```

Key implementation points:

- **Extraction** — `BasicPdfExtractor` parses digital PDFs natively; if the text is empty or parsing fails, it rasterises pages with Poppler (`pdftoppm`) and runs Tesseract OCR (Spanish).
- **Chunking** — `BasicTextChunker` produces fixed-size chunks of 1,200 characters with a 200-character overlap so sentences cut at a boundary keep their context.
- **Retrieval** — `DocumentChunkRepository` orders chunks by pgvector distance to the query embedding and returns the 4 closest (soft-deleted documents are excluded).
- **Generation** — `OpenAiLlmAdapter` calls `gpt-4o-mini` with `temperature: 0.0` and a strict `json_schema` response format, so the output can be persisted directly as a `DietaryPlan` linked to the chunks used.

## 🏗 Architecture

The backend follows **Hexagonal Architecture (Ports & Adapters)** with **DDD** and **TDD**. Use cases depend only on interfaces; OpenAI, PDF parsing and persistence are adapters that can be swapped without touching the application core.

```mermaid
flowchart TB
    UI[Next.js 16 SPA<br/>:80] -- REST + JWT --> API
    subgraph Backend["Symfony 8 API (:8000)"]
        API[Controllers<br/>Infrastructure/Controller] --> UC[Use cases<br/>GenerateClinicalDietUseCase<br/>IngestClinicalDocumentUseCase]
        UC --> P{{Ports<br/>Domain/Service}}
        P --> AD1[OpenAiEmbeddingAdapter]
        P --> AD2[OpenAiLlmAdapter]
        P --> AD3[BasicPdfExtractor]
        P --> AD4[BasicTextChunker]
        UC --> R[Doctrine repositories]
    end
    AD1 & AD2 --> OAI[(OpenAI API)]
    R --> DB[(PostgreSQL 16 + pgvector)]
```

| Layer | Location | Contents |
|---|---|---|
| Domain | `src/Domain/Service` | Ports: `EmbeddingGeneratorInterface`, `LlmInferenceInterface`, `PdfExtractorInterface`, `TextChunkerInterface` |
| Application | `src/Application/UseCase` | `GenerateClinicalDietUseCase`, `IngestClinicalDocumentUseCase` |
| Infrastructure | `src/Infrastructure` | Controllers, Doctrine entities and repositories, OpenAI / PDF adapters, console commands, demo fixtures |

More diagrams (C4 context and containers, domain and hexagonal class diagrams, ER model, RAG sequence, security) live in [`diagrams/`](diagrams) as Mermaid files. Design notes per area are in [`context/`](context).

## 🧰 Tech stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.4, Symfony 8.0, Doctrine ORM 3, LexikJWTAuthenticationBundle, NelmioApiDocBundle (OpenAPI / Swagger UI), NelmioCorsBundle |
| AI | OpenAI `text-embedding-3-small` (embeddings), `gpt-4o-mini` (generation) |
| Data | PostgreSQL 16 with `pgvector` (`vector(1536)` column) |
| Document processing | smalot/pdfparser, Poppler, Tesseract OCR |
| Frontend | Next.js 16 (App Router), React 19, TypeScript, Tailwind CSS 4, shadcn/ui, Recharts, lucide-react |
| Quality | PHPUnit, ESLint, `tsc --noEmit` |
| DevOps | Docker Compose, GitHub Actions (CI + SSH deploy to a Hetzner VPS) |

## 🚀 Getting started

### Prerequisites

- Docker and Docker Compose
- Git
- An OpenAI API key (only needed for real ingestion and generation; the demo seed works without it)

### 1. Clone

```bash
git clone https://github.com/unaip1996/b2b_nutricion.git
cd b2b_nutricion
```

### 2. Configure the environment

```bash
cp .env.example .env
```

Edit `.env` and set at least `OPENAI_API_KEY`, `APP_SECRET` and `JWT_PASSPHRASE`. For local use keep `NEXT_PUBLIC_API_URL=http://localhost:8000`; if you leave it unset, the frontend points to the production API.

### 3. Start the containers

```bash
docker compose up -d --build
```

This starts three services:

| Container | Image | Port | Role |
|---|---|---|---|
| `nutri_db` | `pgvector/pgvector:pg16` | `5433` → 5432 | PostgreSQL with the vector extension |
| `nutri_php` | `php:8.4-cli` + Poppler + Tesseract | `8000` | Symfony API (PHP built-in server) |
| `nutri_frontend` | `node:20-alpine` | `80` → 3000 | Next.js app (built on start-up, so the first boot takes a few minutes) |

### 4. Prepare the backend

```bash
# PHP dependencies
docker exec -it nutri_php composer install

# Key pair for JWT authentication (uses JWT_PASSPHRASE)
docker exec -it nutri_php php bin/console lexik:jwt:generate-keypair

# Database schema (including the pgvector column)
docker exec -it nutri_php php bin/console doctrine:migrations:migrate -n
```

### 5. Create a user

Either load the [demo data](#-demo-data) (recommended) or create a single administrator:

```bash
docker exec -it nutri_php php bin/console app:create-admin
```

> `app:create-admin` always creates `admin@clinica.com` with password `password123`. Change the password from **My profile** right after the first login.

### 6. Open the app

| Service | URL |
|---|---|
| Web platform | http://localhost |
| REST API | http://localhost:8000/api |
| Swagger UI | http://localhost:8000/api/doc |
| OpenAPI JSON | http://localhost:8000/api/doc.json |

## 🌱 Demo data

The demo dataset is **100 % synthetic** (no real people, guidelines or papers). It works directly in `dev` and `test`; in `prod` it refuses to run unless you opt in with `ALLOW_DEMO_SEED=1`.

```bash
# 1. Dev dependencies (includes doctrine-fixtures-bundle and fakerphp/faker)
docker exec -it nutri_php composer install

# 2. Users, patients, measurements and diet plans (group "demo")
#    --append is MANDATORY: tables are never purged. Idempotent: safe to re-run.
docker exec -it nutri_php php bin/console doctrine:fixtures:load --group=demo --append

# 3. Synthetic RAG knowledge base (does NOT call OpenAI; uses placeholder embeddings)
docker exec -it nutri_php php bin/console app:seed:knowledge

# 3b. (Optional) Real embeddings: shows estimated tokens and cost and asks for confirmation
docker exec -it nutri_php php bin/console app:seed:knowledge --with-embeddings

# 4. (Optional) Generate AI plans for the demo patients flagged for it (spends tokens, asks for confirmation)
docker exec -it nutri_php php bin/console app:seed:diets --dry-run   # preview patients and cost
docker exec -it nutri_php php bin/console app:seed:diets
```

> ⚠️ Never drop `--append` or use `--purge-with-truncate`: without `--append`, Doctrine empties the tables before loading. Data is deterministic (fixed Faker `es_ES` seed and anchor date 2026-11-01).

**What gets created**

- 1 admin and 2 nutritionists.
- 15 patients (`DEMO-001` … `DEMO-015`) covering coeliac disease, lactose intolerance, type 2 diabetes, hypertension, nut allergy, vegan diet, obesity and underweight, each with 3–6 measurements.
- 4 seven-day plans built **without AI** that respect each patient's restrictions (coeliac, diabetic, vegan and nut-allergic).
- 6 patients flagged for `app:seed:diets` and the rest without a plan, ready for a live demo (e.g. `DEMO-013`, obesity, is a good candidate).
- Chunks with placeholder embeddings are not returned by semantic search until you run `--with-embeddings`.

**Demo accounts**

The fixtures create three accounts: `admin.demo@demo.invalid` (admin), `nutricionista1.demo@demo.invalid` and `nutricionista2.demo@demo.invalid` (nutritionists). Their passwords are defined in [`DemoCatalog.php`](src/Infrastructure/DataFixtures/Demo/DemoCatalog.php) and are meant for local use only.

> 🔒 On any server reachable from the internet, change these passwords (or delete the demo users) right after seeding, and do the same with the default `app:create-admin` account.

<details>
<summary><b>Seeding in production (explicit opt-in)</b></summary>

Requires dev dependencies (`composer install` without `--no-dev`). Demo records use the `DEMO-` / `[DEMO]` prefix and `@demo.invalid` emails, but they are added to the same database as real data: do it only on a demo installation.

```bash
docker exec -it nutri_php composer install
docker exec -it -e ALLOW_DEMO_SEED=1 nutri_php php bin/console doctrine:fixtures:load --group=demo --append --no-interaction
docker exec -it -e ALLOW_DEMO_SEED=1 nutri_php php bin/console app:seed:knowledge
# Optional (spends OpenAI tokens; shows cost and asks for confirmation):
docker exec -it -e ALLOW_DEMO_SEED=1 nutri_php php bin/console app:seed:knowledge --with-embeddings
```

</details>

## 🖥 Console commands

All commands run inside the PHP container: `docker exec -it nutri_php php bin/console <command>`.

| Command | Description |
|---|---|
| `app:create-admin` | Creates the default admin `admin@clinica.com` / `password123`. |
| `app:rag:ingest <filepath>` | Ingests a PDF from the command line and stores its embeddings. |
| `app:rag:generate "<query>"` | Runs a free-text query against the RAG engine (smoke test). |
| `app:seed:knowledge [--with-embeddings]` | Seeds the synthetic knowledge base. |
| `app:seed:diets [--dry-run] [-p DEMO-012]` | Generates AI plans for demo patients flagged for it. |
| `app:measure-rag-latency` | Measures end-to-end RAG latency over 10 iterations. |
| `app:measure-split-latency` | Measures retrieval (pgvector) vs. inference (OpenAI) latency separately. |

## 📡 API reference

Interactive documentation: **`/api/doc`**. Every route except `/api/login_check` and `/api/doc` requires a `Bearer` JWT.

```bash
# Get a token
curl -X POST http://localhost:8000/api/login_check \
  -H "Content-Type: application/json" \
  -d '{"username":"<your-email>","password":"<your-password>"}'
```

| Method | Endpoint | Description |
|---|---|---|
| `POST` | `/api/login_check` | Authenticate and receive a JWT |
| `GET` | `/api/dashboard/stats` | Dashboard KPIs and recent RAG activity |
| `GET` · `POST` | `/api/patients` | List (paginated, filterable) / create patients |
| `GET` · `PUT` · `DELETE` | `/api/patients/{id}` | Read / update / delete a patient |
| `GET` | `/api/patients/{patientId}/diets` | Diet history of a patient |
| `POST` | `/api/diets/generate` | Generate a diet plan with the RAG engine |
| `GET` · `PUT` · `DELETE` | `/api/diets/{id}` | Read / edit / delete a diet plan |
| `POST` | `/api/ingest` | Upload and vectorise a PDF |
| `GET` | `/api/knowledge-base` | List ingested documents |
| `DELETE` | `/api/knowledge-base/{id}` | Remove a document from the knowledge base |
| `GET` · `PUT` | `/api/profile` | Current user's profile |
| `GET` · `POST` | `/api/users` | List / create users *(admin)* |
| `GET` · `PUT` · `DELETE` | `/api/users/{id}` | Read / update / delete a user *(admin)* |

## 🔐 Roles and permissions

| Capability | Nutritionist (`ROLE_NUTRITIONIST`) | Admin (`ROLE_ADMIN`) |
|---|:---:|:---:|
| Patients, measurements and diet plans | ✅ | ✅ |
| RAG generation and diet editing | ✅ | ✅ |
| Knowledge base (upload, list, delete) | ✅ | ✅ |
| Own profile (email and password) | ✅ | ✅ |
| User management and role assignment | — | ✅ |

`PUT /api/profile` only updates the current user's email and password, so roles can only be changed by an admin through `/api/users/{id}`.

## 🧪 Testing and CI/CD

The backend is developed test-first with PHPUnit (entities, repositories, use cases, controllers and demo fixtures). OpenAI and PDF parsing are replaced by stubs (`tests/Stub`), so **tests never call external APIs**. The test bootstrap recreates an isolated `app_test` database with the `vector` extension on every run.

```bash
# Full test suite
docker exec -it nutri_php php bin/phpunit

# Coverage report (requires Xdebug or PCOV in the container)
docker exec -e XDEBUG_MODE=coverage -it nutri_php php bin/phpunit --coverage-text

# Frontend checks
cd frontend && npm ci && npm run check && npm run lint && npm run build
```

GitHub Actions workflows:

- **[`ci.yml`](.github/workflows/ci.yml)** — on every push and pull request: PHP 8.4 + pgvector service, `composer validate`, JWT key generation and PHPUnit; Node 20 type check, lint and production build of the frontend.
- **[`deploy.yml`](.github/workflows/deploy.yml)** — on push to `main`: connects to the VPS over SSH, resets to `origin/main`, rebuilds the containers and clears the Symfony cache.

## 📂 Project structure

```text
b2b_nutricion/
├── .github/workflows/   # CI and deployment pipelines
├── config/              # Symfony configuration (security, JWT, CORS, Doctrine, API docs)
├── context/             # Design notes per area (architecture, infra, API, RAG, frontend)
├── diagrams/            # Mermaid diagrams (C4, UML, ER, sequence, security)
├── docs/screenshots/    # Screenshots used in this README
├── frontend/            # Next.js 16 SPA
│   └── src/
│       ├── app/         # App Router pages (login, dashboard, patients, diets, rag, knowledge-base, users, profile)
│       ├── components/  # UI components (shadcn/ui + domain components)
│       └── lib/         # API client and auth helpers
├── migrations/          # Doctrine migrations
├── src/
│   ├── Application/     # Use cases
│   ├── Domain/          # Ports (interfaces)
│   └── Infrastructure/  # Controllers, entities, repositories, adapters, commands, fixtures
├── tests/               # PHPUnit suites and stubs
├── docker-compose.yml
└── Dockerfile
```

## 📊 Results

Figures measured on the production deployment and reported in the thesis:

| Metric | Target | Result |
|---|---|---|
| Test coverage of the clinical core | > 80 % | **95.46 %** |
| Average retrieval latency (embedding + pgvector search) | < 1,500 ms | **≈ 726 ms** |
| Average generation latency (OpenAI, 7-day plan, 2,000 kcal) | — | ≈ 10.6 s |
| Relevant evidence in the top-3 retrieved chunks | — | 100 % of evaluated runs |

The bottleneck is token generation on the LLM side, not the platform's own retrieval layer.

## 🗺 Roadmap

- Patient portal (read-only role to view their own plans and progress).
- Internationalisation (i18n) of the interface.
- PDF export of diet plans for printing or emailing.
- Automatic RAG quality evaluation (e.g. RAGAS faithfulness and answer relevance).
- Approximate nearest-neighbour index (HNSW) on embeddings as the knowledge base grows.

## ⚕️ Disclaimer

NutriSupport AI is an academic prototype and a **decision-support tool**, not a medical device. AI-generated plans must always be reviewed and validated by a qualified professional before being given to a patient. All demo data is synthetic.

## 👨‍💻 Author and license

**Unai Perez De la Torre** — Full Stack Software Engineer
Bachelor's Thesis in Computer Engineering, Universidad Internacional de La Rioja (UNIR). Supervisor: Luis Eduardo Bayonet Robles.

Released under the [Apache License 2.0](LICENSE).
