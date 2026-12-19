# Frontend disajikan sebagai static file oleh container `web` (nginx)
# File ini hanya placeholder build step untuk CI/CD.
FROM node:20-alpine AS build
WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm ci || npm install
COPY . .
RUN npm run build
# Output: /app/dist — salin isi dist ke ./frontend saat deploy