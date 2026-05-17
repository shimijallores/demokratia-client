# Demokratia Client — Full Context

## Overview

**Demokratia** is a Philippine COMELEC ACM (Automated Counting Machine) simulation consisting of two Laravel apps:

- **Client App** (`demokratia-client`) — Runs on the precinct machine. Handles ballot casting, local storage, and transmission to the server.
- **Server App** (`demokratia-server`) — Central server that receives, decrypts, aggregates, and tallies ballots from multiple precincts.

This document covers the **client app** exclusively.

## Tech Stack

| Layer      | Technology                                            |
| ---------- | ----------------------------------------------------- |
| Backend    | Laravel 13 (PHP 8.3)                                  |
| Frontend   | Vue 3 + Inertia.js v3 + TypeScript                    |
| Styling    | Tailwind CSS v4 + shadcn-vue                          |
| Routing    | Laravel Wayfinder (auto-generated TS route functions) |
| Build      | Vite 8                                                |
| Database   | SQLite (local, offline-first)                         |
| Encryption | AES-256-GCM (via OpenSSL)                             |

## Architecture

### Design Pattern

- **Services & Actions** — All business logic lives in `app/Services/` and `app/Actions/`. Controllers are thin: they validate input, call services/actions, and return responses.
- **No logic in controllers** — Controllers delegate to services. Actions wrap single-use service calls for clarity.
- **Offline-first** — Ballots are stored locally in SQLite. Transmission to the server is a separate step (manual or automatic).

### Directory Structure

```
app/
├── Actions/
│   ├── Ballot/
│   │   ├── SubmitBallotAction.php      # Submits a ballot locally
│   │   ├── TransmitBallotAction.php    # Triggers transmission to server
│   │   └── ExportBallotAction.php      # Exports to encrypted .acm file
│   └── Candidate/
│       └── ImportCandidatesAction.php  # Imports candidates from CSV/JSON
├── Http/Controllers/
│   ├── BallotController.php            # GET / → Ballot page
│   ├── Admin/
│   │   ├── DashboardController.php     # GET /admin/dashboard
│   │   ├── CandidateController.php     # GET /admin/candidates
│   │   ├── TransmissionController.php  # GET/POST /admin/transmission
│   │   ├── ExportController.php        # GET /admin/export, GET /admin/export/csv
│   │   ├── LogController.php           # GET /admin/logs
│   │   └── SettingsController.php      # GET /admin/settings
│   └── Api/
│       ├── BallotController.php        # GET/POST /api/ballot/*
│       ├── CandidateImportController.php # POST /api/candidates/import
│       ├── TransmissionController.php  # POST /api/ballot/transmit, /api/ballot/export
│       └── SettingsController.php      # PATCH /api/settings
├── Models/
│   ├── Ballot.php          # UUID primary key, hasMany selections
│   ├── BallotSelection.php # Links ballot to candidate + position
│   ├── Candidate.php       # position, party, ballot_number
│   ├── TransmissionLog.php # Tracks transmission batches
│   └── Setting.php         # Key-value store for runtime config
└── Services/
    ├── BallotService.php       # Submit, get stats, get pending ballots
    ├── CandidateService.php    # List by position, import CSV/JSON
    ├── EncryptionService.php   # AES-256-GCM encrypt, chunk, checksum
    ├── SettingsService.php     # Read/write settings (DB → .env fallback)
    └── TransmissionService.php # Transmit to server or export to flash drive

resources/js/
├── app.ts                  # Inertia setup, layout resolution
├── layouts/
│   ├── BallotLayout.vue    # Navbar + 60% width centered content
│   └── AdminLayout.vue     # Navbar + sub-nav tabs + 60% width
├── pages/
│   ├── Ballot.vue          # Voting flow: vote → review → confirm
│   └── Admin/
│       ├── Dashboard.vue   # Stats overview
│       ├── Candidates.vue  # Tabbed candidate list + CSV import modal
│       ├── Transmission.vue # Send to network + recent transmission logs
│       ├── Export.vue      # Download CSV or encrypted .acm
│       ├── Log.vue         # Full transmission log (paginated)
│       └── Settings.vue    # Editable server/connection config
├── composables/
│   ├── useBallot.ts        # Selection state, submit, reset
│   ├── useCandidates.ts    # Fetch candidates from API
│   └── useTransmission.ts  # Transmit/export with progress
├── types/                  # TypeScript type definitions
└── lib/flashToast.ts       # Converts Laravel flash messages to toasts
```

## Database Schema

### `candidates`

| Column        | Type                        | Notes                                                  |
| ------------- | --------------------------- | ------------------------------------------------------ |
| id            | bigint                      | Auto-increment                                         |
| name          | string                      | Candidate name                                         |
| position      | enum                        | `president`, `vice_president`, `senator`, `party_list` |
| party         | string, nullable            | Political party                                        |
| ballot_number | string                      | Display number on ballot                               |
| photo_url     | string, nullable            | Photo URL                                              |
| Index         | `(position, ballot_number)` |                                                        |

### `ballots`

| Column                | Type                | Notes                           |
| --------------------- | ------------------- | ------------------------------- |
| id                    | uuid                | Primary key, auto-generated     |
| submitted_at          | timestamp           | When the vote was cast          |
| transmitted           | boolean             | Default `false`                 |
| batch_id              | uuid, nullable      | Transmission batch UUID         |
| dispatch_mode         | enum, nullable      | `stream` or `flashdrive`        |
| dispatch_requested_at | timestamp, nullable | When transmission was requested |

### `ballot_selections`

| Column       | Type                                    | Notes                            |
| ------------ | --------------------------------------- | -------------------------------- |
| id           | bigint                                  | Auto-increment                   |
| ballot_id    | uuid (FK → ballots)                     | Cascade delete                   |
| candidate_id | bigint (FK → candidates)                | Cascade delete                   |
| position     | string                                  | Position key (e.g., `president`) |
| Indexes      | `ballot_id`, `(candidate_id, position)` |                                  |

### `transmission_logs`

| Column           | Type                 | Notes                                          |
| ---------------- | -------------------- | ---------------------------------------------- |
| id               | bigint               | Auto-increment                                 |
| batch_id         | uuid                 | Transmission batch UUID                        |
| mode             | enum                 | `stream` or `flashdrive`                       |
| started_at       | timestamp, nullable  |                                                |
| completed_at     | timestamp, nullable  |                                                |
| status           | enum                 | `pending`, `in_progress`, `complete`, `failed` |
| error_message    | text, nullable       |                                                |
| chunks_total     | unsigned int         | Default 0                                      |
| chunks_confirmed | unsigned int         | Default 0                                      |
| trigger_source   | enum                 | `ballot_ui` or `admin`                         |
| Indexes          | `batch_id`, `status` |                                                |

### `settings`

| Column | Type           | Notes                                  |
| ------ | -------------- | -------------------------------------- |
| id     | bigint         | Auto-increment                         |
| key    | string         | Unique (e.g., `server_url`, `api_key`) |
| value  | text, nullable | Stored value                           |

## Routes

### Web Routes (Inertia pages)

| Method | Path                  | Controller                            | Page                   |
| ------ | --------------------- | ------------------------------------- | ---------------------- |
| GET    | `/`                   | BallotController@index                | Ballot.vue             |
| GET    | `/admin/dashboard`    | Admin/DashboardController@index       | Admin/Dashboard.vue    |
| GET    | `/admin/candidates`   | Admin/CandidateController@index       | Admin/Candidates.vue   |
| GET    | `/admin/transmission` | Admin/TransmissionController@index    | Admin/Transmission.vue |
| POST   | `/admin/transmit`     | Admin/TransmissionController@transmit | (redirect back)        |
| POST   | `/admin/export`       | Admin/TransmissionController@export   | (redirect back)        |
| GET    | `/admin/export`       | Admin/ExportController@index          | Admin/Export.vue       |
| GET    | `/admin/export/csv`   | Admin/ExportController@csv            | (CSV download)         |
| GET    | `/admin/logs`         | Admin/LogController@index             | Admin/Log.vue          |
| GET    | `/admin/settings`     | Admin/SettingsController@index        | Admin/Settings.vue     |

### API Routes (JSON)

| Method | Path                          | Controller                          | Purpose                              |
| ------ | ----------------------------- | ----------------------------------- | ------------------------------------ |
| GET    | `/api/candidates`             | Api/BallotController@candidates     | Get candidates grouped by position   |
| POST   | `/api/ballot/submit`          | Api/BallotController@submit         | Submit a ballot locally              |
| GET    | `/api/ballot/status/{id}`     | Api/BallotController@status         | Check ballot transmission status     |
| POST   | `/api/candidates/import`      | Api/CandidateImportController@store | Import candidates from CSV/JSON file |
| POST   | `/api/ballot/transmit`        | Api/TransmissionController@transmit | Transmit pending ballots to server   |
| POST   | `/api/ballot/export`          | Api/TransmissionController@export   | Export to encrypted .acm file        |
| GET    | `/api/ballot/export/download` | Api/TransmissionController@download | Download exported .acm file          |
| PATCH  | `/api/settings`               | Api/SettingsController@update       | Save connection settings             |

## Design System

### Theme: Emerald Green

- **Primary**: `oklch(0.596 0.145 163.225)` — Emerald green
- **Primary foreground**: `oklch(0.985 0 0)` — Near white
- **Background (light)**: `oklch(1 0 0)` — Pure white
- **Background (dark)**: `oklch(0.145 0 0)` — Near black
- **Border**: `oklch(0.922 0.007 164.465)` — Light greenish gray
- **Ring**: Same as primary
- **Destructive**: `oklch(0.577 0.245 27.325)` — Red

### Layout

- **Width**: `mx-auto w-full lg:w-[60%]` — Centered, 60% width on large screens
- **Font**: Instrument Sans (via Bunny CDN), weights 400/500/600
- **Navbar**: Sticky top, `bg-background/80 backdrop-blur-md`, bottom border
- **Logo**: Circular (`rounded-full`, 36×36px) with "Demokratia" text beside it
- **Theme toggle**: Sun/Moon icon button in navbar
- **Navigation**: Pill-style toggle (Ballot / Dashboard) in navbar; tab bar in admin layout

### Component Conventions

- **Cards**: `rounded-2xl bg-card shadow-sm ring-1 ring-border`
- **Tables**: `h-12 px-4` on headers, `px-4 py-4` on cells
- **Buttons**: shadcn-vue Button component
- **Badges**: shadcn-vue Badge with `variant="default" | "secondary" | "outline" | "destructive"`
- **Toasts**: vue-sonner via `<Toaster />` in layouts
- **Modals**: shadcn-vue Dialog for create/edit/import actions

### Dark Mode

- Toggled via `document.documentElement.classList.toggle('dark')`
- CSS variables swap in `.dark` class scope
- All components use semantic color tokens (`bg-background`, `text-foreground`, etc.)

### ⚠️ IMPORTANT: Apply Same Design to Server App

The server app (`demokratia-server`) **must use the identical design system**:

- Same CSS variables (emerald green theme)
- Same `oklch` color values
- Same `60%` max-width layout on `lg+` screens
- Same `rounded-2xl` cards, `ring-1 ring-border` borders
- Same `h-12 px-4` table headers, `px-4 py-4` table cells
- Same Instrument Sans font
- Same navbar style with circular logo + "Demokratia" text
- Same dark mode toggle approach
- Same shadcn-vue components

This ensures visual consistency between the precinct client and the central server dashboard.

## Client ↔ Server Sync

### How Transmission Works

1. **Configure settings** on the client (Settings page):
    - `server_url` — URL of the server app (e.g., `http://localhost:8080`)
    - `precinct_id` — Unique identifier for this precinct (e.g., `NCR-QC-001`)
    - `api_key` — Auth key generated by the server for this precinct
    - `aes_key` — Shared AES-256 encryption key (64 hex chars = 32 bytes)

2. **Cast ballots** on the client — stored locally in SQLite

3. **Transmit** (from Dashboard → Transmit page):
    - Client fetches all pending ballots (`transmitted = false`)
    - Encrypts payload with AES-256-GCM using the `aes_key`
    - Computes SHA-256 checksum of the raw JSON
    - Chunks the encrypted payload (512KB chunks)
    - Calls server API in 3 steps:
        1. `POST {server_url}/api/v1/upload/init` — Initializes upload, gets `session_id`
        2. `POST {server_url}/api/v1/upload/chunk` — Uploads each chunk
        3. `POST {server_url}/api/v1/upload/finalize` — Finalizes with checksum
    - Marks ballots as `transmitted = true` with the `batch_id`
    - Logs the transmission in `transmission_logs`

### Server API Endpoints (What the Server Must Provide)

| Method | Path                      | Headers                                                           | Body                                                              | Response                 |
| ------ | ------------------------- | ----------------------------------------------------------------- | ----------------------------------------------------------------- | ------------------------ |
| POST   | `/api/v1/upload/init`     | `Authorization: Bearer {api_key}`, `X-Precinct-ID: {precinct_id}` | `{ precinct_id, batch_id, ballot_count, total_chunks, checksum }` | `{ session_id }`         |
| POST   | `/api/v1/upload/chunk`    | `Authorization: Bearer {api_key}`                                 | `{ session_id, chunk_index, total_chunks, data (base64) }`        | `{ status: "ok" }`       |
| POST   | `/api/v1/upload/finalize` | `Authorization: Bearer {api_key}`                                 | `{ session_id, checksum }`                                        | `{ status: "complete" }` |

### Encryption Details

- **Algorithm**: AES-256-GCM
- **Key format**: 64 hex characters (32 bytes)
- **IV**: 12 random bytes, prepended to ciphertext
- **Output**: `base64(iv + ciphertext)` — GCM tag is handled by OpenSSL internally
- **Checksum**: SHA-256 of the raw JSON payload (before encryption)

### Flash Drive Export (Offline Transmission)

- Exports pending ballots as `{PRECINCT_ID}__{BATCH_ID}__{TIMESTAMP}.acm`
- File is AES-encrypted binary (base64 decoded)
- Stored in `storage/app/exports/`
- Can be downloaded via `/api/ballot/export/download?filename=...`
- Physical transport to the server location, then imported manually

### Where to Get API Keys

1. On the **server app**, register a new precinct (e.g., via admin panel or seeder)
2. The server generates and stores:
    - `api_key` — Random secure string for this precinct
    - `aes_key` — 64-char hex string for encryption
3. Enter these values in the client's **Settings** page (`/admin/settings`)
4. Alternatively, set them in `.env` as fallback:
    ```
    SERVER_API_URL=http://localhost:8080
    PRECINCT_ID=NCR-QC-001
    PRECINCT_API_KEY=your-api-key-here
    AES_KEY=your-aes-key-here
    ```

### Settings Priority

Settings are resolved in this order:

1. **Database** (`settings` table) — Values saved via Settings page
2. **Config** (`config/services.server.*`) — Values from `.env`
3. **Empty string** — If neither is set

## Running the App

### Development

```bash
composer run dev
# Runs: php artisan serve (port 8001), queue worker, and Vite dev server
```

### Seeding Candidates

```bash
php artisan db:seed --class=CandidateSeeder
# Seeds 2028 Philippine election candidates (President, VP, Senator, Party-list)
```

### Importing Candidates

- Upload CSV/JSON via Admin → Candidates → "Import CSV" button
- Required columns: `ballot_number`, `name`, `position`, `party`, `photo_url`
- Position values: `president`, `vice_president`, `senator`, `party_list` (or variations like "VP", "party-list")

## Key Implementation Notes

- **Ballot ID**: UUID, auto-generated on creation
- **No authentication** — The app is designed for a controlled precinct environment
- **No login required** — Anyone with access to the machine can vote
- **One ballot at a time** — After submission, the voter is prompted to continue or stop
- **Validation**: All positions must have at least one selection before submission
- **Max selections**: President (1), VP (1), Senator (12), Party-list (1)
- **Wayfinder**: Run `php artisan wayfinder:generate` after any route changes
- **Pint**: Run `vendor/bin/pint --dirty --format agent` before committing PHP changes
