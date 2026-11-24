# BoardMap Security

Independent security laboratory copy of BoardMap. This repository is separate from the original capstone project. Its database URL example targets only `boardmap_security_db`; do not point this copy at the original database.

## Backend setup (Windows PowerShell)

```powershell
cd Backend
py -m venv .venv
.venv\Scripts\Activate.ps1
pip install -r requirements.txt
Copy-Item .env.example .env
```

Edit `Backend/.env` with a local PostgreSQL application role and a random JWT secret of at least 32 characters. Create a separate database named `boardmap_security_db`, owned by a dedicated application/migration role, then apply migrations:

```powershell
createdb -U postgres boardmap_security_db
alembic upgrade head
uvicorn app.main:app --reload --host 127.0.0.1 --port 8000
```

Migrations are additive and target only the database named in `DATABASE_URL`. Review that URL before running migrations. `AUTO_CREATE_TABLES` remains false.

The `TRUSTED_PROXY_IPS` setting is empty by default. Forwarded IP headers are ignored unless the direct peer is explicitly configured as a trusted proxy. OTP reset delivery requires SMTP settings; the API reports a delivery/configuration error when SMTP is unavailable and never returns the OTP.

## Flutter setup

```powershell
cd Frontend/boardmap_project
flutter pub get
flutter run -d chrome --web-port=5000 --dart-define=BOARDMAP_API_URL=http://127.0.0.1:8000
```

Set the API URL to `http://10.0.2.2:8000` for Android Emulator.

## Current capabilities

The copied application retains renter discovery, GIS map, favorites, KNN recommendations, owner listing workflows, administrator moderation, and issue reports. Security work adds persistent sign-in failure tracking, account lockout, IP blocking, database-backed idle sessions, audit events, OTP storage, password history, and administrator security monitoring. `docs/` records implementation limits where the instructor handout or deployment credentials are not present.
