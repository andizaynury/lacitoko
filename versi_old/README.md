# LaciToko

POS + inventaris + keuangan + toko online untuk toko kelontong.

## Stack
- PHP 8.3 + Slim 4 + PDO (backend)
- Vue 3 + Vite + TypeScript + Pinia + Tailwind (frontend)
- MySQL 8
- Nginx + PHP-FPM + Docker Compose

## Menjalankan dari Nol

```bash
# 1. Siapkan env
cp .env.example .env
cp backend/.env.example backend/.env

# 2. Bangun frontend (build static → frontend/dist)
cd frontend
npm install
npm run build
cp -r dist/. ../frontend/    # hasil build disajikan nginx
cd ..

# 3. Jalankan stack
docker compose up -d --build

# 4. Migrasi & seed
docker compose exec backend php bin/migrate.php
docker compose exec backend php bin/seed.php







username&pw docker:
endyzan
andigan123


wsl --status
wsl --set-default-version 2
