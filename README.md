# 🧠 NutriSupport AI - B2B Clinical Nutritional Support Platform

![PHP Version](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php)
![Symfony Version](https://img.shields.io/badge/Symfony-8.0-000000?style=flat-square&logo=symfony)
![Next.js](https://img.shields.io/badge/Next.js-16-000000?style=flat-square&logo=next.js)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL_pgvector-336791?style=flat-square&logo=postgresql)
![Docker](https://img.shields.io/badge/Docker-Infrastucture-2496ED?style=flat-square&logo=docker)

Corporate (B2B) clinical decision support platform for nutrition professionals. The system automates the design of personalized dietary plans by integrating Artificial Intelligence through **Retrieval-Augmented Generation (RAG)**, mitigating the risk of algorithmic hallucinations and confining medical reasoning to validated scientific literature.

---

## 📑 Table of Contents
- [🧠 NutriSupport AI - B2B Clinical Nutritional Support Platform](#-nutrisupport-ai---b2b-clinical-nutritional-support-platform)
  - [📑 Table of Contents](#-table-of-contents)
  - [🚀 Key Features](#-key-features)
  - [🏗 System Architecture](#-system-architecture)
  - [⚙️ Prerequisites](#️-prerequisites)
  - [🛠 Installation and Deployment (Local)](#-installation-and-deployment-local)
  - [💻 Usage and Endpoints](#-usage-and-endpoints)
  - [🧪 Testing and Code Quality](#-testing-and-code-quality)
  - [🌱 Cómo sembrar datos](#-cómo-sembrar-datos)
  - [👨‍💻 Author](#-author)

---

## 🚀 Key Features

* **RAG Inference Engine:** Ingestion of medical literature in PDF format, semantic chunking, and vectorization using OpenAI's `text-embedding-3-small` model.
* **Vector Search:** Knowledge persistence and high-efficiency retrieval via cosine similarity using **PostgreSQL + pgvector**.
* **Deterministic Generation:** Strict injection of medical context and patient history (allergies, biometrics, pathologies) into dynamic prompts for `GPT-4o-mini`.
* **Domain-Driven Design (DDD):** Core clinical logic completely isolated from the infrastructure, ensuring mathematical and medical integrity.
* **Reactive & Secure SPA:** B2B interface developed in Next.js featuring a clinical design system (Tailwind CSS) and Role-Based Access Control (JWT).

---

## 🏗 System Architecture

The backend is built under the **Hexagonal Architecture (Ports and Adapters)** pattern coupled with TDD and DDD methodologies.

* **Domain Layer:** Pure clinical entities (`Patient`, `DietaryPlan`, `Measurement`) with no external dependencies.
* **Application Layer:** Use Case orchestration (e.g., `GenerateClinicalDietUseCase`, `IngestClinicalDocumentUseCase`).
* **Infrastructure Layer:** Symfony 8.0 framework, Doctrine repositories, API Platform endpoints, and external communication adapters (OpenAI API).

All infrastructure is encapsulated in **immutable Docker containers**, guaranteeing exact parity between development and production environments.

---

## ⚙️ Prerequisites

Ensure you have the following components installed on your machine:
* [Docker](https://docs.docker.com/get-docker/) and Docker Compose.
* Git.
* A valid [OpenAI](https://platform.openai.com/) API Key.

---

## 🛠 Installation and Deployment (Local)

Follow these steps to spin up the entire platform in an isolated environment.

**1. Clone the repository**
```bash
git clone https://github.com/unaip1996/b2b_nutricion.git
cd b2b_nutricion
```

**2. Environment Variables Configuration**
Copy the base configuration file and add your credentials (especially the OpenAI key):
```bash
cp .env.example .env
# Edit the .env file and insert your OPENAI_API_KEY
```

**3. Spin up the Immutable Infrastructure**
Build and start the Nginx server, PHP-FPM, PostgreSQL (pgvector), and the Next.js Frontend:
```bash
docker-compose up -d --build
```

**4. Prepare the Backend (Dependencies, DB, and Security)**
Access the PHP container to initialize the application:
```bash
# Install PHP dependencies
docker exec -it nutri_php composer install

# Generate SSL keys for the JWT authentication system
docker exec -it nutri_php php bin/console lexik:jwt:generate-keypair

# Create the vector database schema and run migrations
docker exec -it nutri_php php bin/console doctrine:migrations:migrate -n
```

**5. Create Administrator User (Optional)**
```bash
docker exec -it nutri_php php bin/console app:create-admin admin@clinica.com password123
```

---

## 💻 Usage and Endpoints

Once the containers are running stably, the services are mapped to the following local ports:

* **B2B Platform (Next.js Frontend):** [http://localhost:3000](http://localhost:3000) *(or your configured port)*
* **Base RESTful API:** `http://localhost:8000/api`
* **Interactive Documentation (Swagger OpenAPI):** [http://localhost:8000/api/doc](http://localhost:8000/api/doc)

---

## 🧪 Testing and Code Quality

The project follows a strict **Test-Driven Development (TDD)** methodology with Code Coverage exceeding **95%** in the core clinical domain.

To run the complete suite of unit and integration tests:
```bash
docker exec -it nutri_php php bin/phpunit
```

To generate the visual code coverage report (requires Xdebug):
```bash
docker exec -e XDEBUG_MODE=coverage -it nutri_php php bin/phpunit --coverage-text
```

---

## 🌱 Cómo sembrar datos

Datos de demostración **100 % sintéticos** para la defensa del TFG (sin personas, guías ni papers reales). En local/dev/test funcionan directamente. En **producción se niegan a ejecutarse** salvo opt-in explícito con `ALLOW_DEMO_SEED=1` (ver más abajo).

```bash
# 1. Dependencias de desarrollo (incluye doctrine/doctrine-fixtures-bundle y fakerphp/faker)
docker exec -it nutri_php composer install

# 2. Usuarios, pacientes, mediciones y planes dietéticos (grupo "demo")
#    --append es OBLIGATORIO: nunca se purgan tablas. Es idempotente: se puede repetir sin duplicar.
docker exec -it nutri_php php bin/console doctrine:fixtures:load --group=demo --append

# 3. Base de conocimiento RAG sintética (NO llama a OpenAI; usa embeddings de marcador)
docker exec -it nutri_php php bin/console app:seed:knowledge

# 3b. (Opcional) Embeddings reales: muestra tokens y coste estimados y pide confirmación antes de llamar a OpenAI
docker exec -it nutri_php php bin/console app:seed:knowledge --with-embeddings
```

> **Nunca omitas `--append`** ni uses `--purge-with-truncate`: sin `--append`, Doctrine **vacía las tablas** antes de cargar. Los datos son deterministas (semilla fija de Faker `es_ES` y fecha ancla 2026-11-01).

**Qué se crea:** 1 admin + 2 nutricionistas; 15 pacientes (celiaquía, intolerancia a la lactosa, diabetes tipo 2, hipertensión, alergia a frutos secos, dieta vegana, obesidad, bajo peso) con 3-6 mediciones cada uno; 4 planes de 7 días (celíaca, diabético, vegano y alérgica a frutos secos) creados sin IA y respetando sus restricciones; **11 pacientes sin plan** para generar uno en directo durante la demo.

### Sembrar en producción (opt-in explícito)

Requiere que las dependencias de desarrollo estén instaladas (`composer install` sin `--no-dev`). Los datos llevan prefijo `DEMO-`/`[DEMO]` y emails `@demo.invalid`, pero **se añaden a la misma base de datos que los datos reales**: hazlo solo en una instalación de demo.

```bash
docker exec -it nutri_php composer install
docker exec -it -e ALLOW_DEMO_SEED=1 nutri_php php bin/console doctrine:fixtures:load --group=demo --append --no-interaction
docker exec -it -e ALLOW_DEMO_SEED=1 nutri_php php bin/console app:seed:knowledge
# Opcional (gasta tokens de OpenAI; muestra coste y pide confirmación):
docker exec -it -e ALLOW_DEMO_SEED=1 nutri_php php bin/console app:seed:knowledge --with-embeddings
```

**Credenciales de demo** (cámbialas o elimina estos usuarios después de la defensa si el servidor es público):

| Rol | Email | Contraseña |
|---|---|---|
| Admin | `admin.demo@demo.invalid` | `DemoAdmin#2026` |
| Nutricionista 1 | `nutricionista1.demo@demo.invalid` | `DemoNutri#2026` |
| Nutricionista 2 | `nutricionista2.demo@demo.invalid` | `DemoNutri#2026` |

Pacientes: historias `DEMO-001` … `DEMO-015`. Sin plan: 002, 004, 006, 008-015 (p. ej. `DEMO-013`, obesidad, es buen candidato para la demo en directo). Los fragmentos RAG con embedding de marcador no aparecen en la búsqueda semántica hasta ejecutar `--with-embeddings`.

---

## 👨‍💻 Author

**Unai Perez De la Torre**  
*Full Stack Software Engineer*  
Project developed as a Bachelor's Thesis (TFG) in Computer Engineering - Universidad Internacional de La Rioja (UNIR).