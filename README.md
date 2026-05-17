# Demokratia Client (Precinct Portal)

Demokratia Client is the local precinct counting portal designed to run offline on local precinct election terminals. It allows voters to cast digital ballots, stores them locally, and implements a multi-step secure upload flow to transmit encrypted ballot batches to the Central Server.

---

## Key Features

1. **Voter Voting Interface:** Responsive ballot casting wizard with instant verification.
2. **Persistent Theme Toggle:** Instant, flash-free light/dark mode persistence synced with `localStorage`.
3. **Step-by-Step Secure Stream Transmission:** Sequential multi-step upload pipeline (`init` -> `chunk` loop -> `finalize`) with a real-time progress bar.
4. **Secure Symmetric Encryption:** High-security **AES-256-GCM** encryption utilizing shared AES keys, ensuring data integrity.
5. **Secure Offline Exports:** Supports exporting pending ballots to encrypted files (`.acm`) or Base64-encrypted CSVs for secure manual transport.

---

## How It Works (Transmission Pipeline)

```mermaid
sequenceDiagram
    participant Client as Demokratia Client
    participant Server as Demokratia Central Server

    Note over Client: Voter casts Ballot
    Client->>Client: Store plaintext Ballot locally

    Note over Client: Admin clicks "Transmit"
    Client->>Client: Encrypt batch with AES-256-GCM (appends IV + Tag)

    Client->>Server: POST /api/v1/upload/init (Batch metadata)
    Server-->>Client: Return Session ID

    loop For each chunk
        Client->>Server: POST /api/v1/upload/chunk (Session ID, index, payload)
        Server-->>Client: Acknowledge chunk
    end

    Client->>Server: POST /api/v1/upload/finalize (Verify checksum)
    Server-->>Client: Complete transmission status
    Note over Client: Mark local ballots as transmitted
```

---

## Getting Started

### Prerequisites

- PHP 8.3+
- Node.js 20+ & NPM
- Composer

### Installation & Run Steps

1. **Install Dependencies:**

    ```bash
    composer install
    npm install
    ```

2. **Configure Environment:**
   Copy `.env.example` to `.env` and configure your local SQLite database, make sure to add the API keys and server config in the '.env':

    ```bash
    cp .env.example .env
    touch database/database.sqlite
    ```

3. **Run Migrations & Seeders:**

    ```bash
    php artisan migrate --seed
    ```

4. **Compile Assets:**

    ```bash
    npm run build
    # Or for development:
    npm run dev
    ```

5. **Start Local Server:**
    ```bash
    php artisan serve --port=8001
    ```
    Open `http://localhost:8001` in your browser.

---

## Testing

Run the feature and unit test suites:

```bash
php artisan test
```
