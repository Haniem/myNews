# Repository Guidelines

## Project Structure & Architecture
This is a Dockerized city-news application: a Laravel 13 API in `backend/` and a Vue 3 + TypeScript SPA in `frontend/`. Backend code is in `backend/app/`; routes, migrations, seeders, and PHPUnit tests are in `routes/`, `database/`, and `tests/`. Frontend pages, components, API code, stores, and types are in `frontend/src/`. Docker services are defined in `compose.yaml`; product context is in `PROJECT_SPEC.md`.

## Build, Test, and Development Commands
Use Docker for the integrated stack:

- `make build` — build service images.
- `make up` / `make down` — start or stop the stack.
- `make migrate` / `make seed` — run Laravel database migrations or seeders in `app`.
- `make test` — run the Laravel test suite in the container.
- `make logs` — follow API, queue, and frontend logs; `make shell` opens an app shell.

For focused work, run `composer test` in `backend/`, or `npm run dev` and `npm run build` in `frontend/`. The frontend build type-checks with `vue-tsc`.

## Coding Style & Naming Conventions
Follow `backend/.editorconfig`: UTF-8, LF endings, four-space indentation (two for YAML), no trailing whitespace, and final newlines. Use PSR-4 PHP namespaces and Laravel conventions: `PascalCase` classes, singular model names, `*Controller`, `*Request`, and focused action classes such as `PublishPublicationAction`. Format backend PHP with `backend/vendor/bin/pint` when dependencies are installed.

Use Vue single-file components with `<script setup lang="ts">`; name components and views in `PascalCase` (for example, `ToastStack.vue`). Keep TypeScript exports descriptive and camelCase; use nearby code’s single-quote style.

## Testing Guidelines
Place backend tests in `backend/tests/Feature` for API/workflow behavior and `backend/tests/Unit` for isolated logic. Name files `*Test.php` and test observable outcomes, validation, authorization, and edge cases. Run `make test` before submitting. No frontend test runner is configured; at minimum run `cd frontend && npm run build` after UI or TypeScript changes.

## Commits, Pull Requests & Configuration
The repository history currently contains only an initial commit, so no commit-message convention is established. Use concise imperative subjects (e.g., `Add event weather validation`). Keep commits scoped. PRs should summarize behavior, note schema/config changes, link relevant issues, include test commands/results, and provide screenshots for UI changes.

Never commit `.env` files, credentials, or generated runtime data; start from each `.env.example`. When adding a Laravel migration, use the current local timestamp in its filename: `YYYY_MM_DD_HHMMSS_description.php` (not a placeholder time).
