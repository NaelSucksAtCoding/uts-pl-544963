# Tahap 1: build aplikasi Vue dengan Node.js
FROM node:22.12.0-alpine3.21 AS build

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

# Alamat API ditentukan saat build (bukan nilai rahasia). Default /api:
# browser memanggil Nginx di container ini, lalu Nginx meneruskan ke backend.
ARG VITE_API_URL=/api
ENV VITE_API_URL=$VITE_API_URL

RUN npm run build

# Tahap 2: sajikan hasil build dengan Nginx.
# Hanya folder dist yang disalin, sehingga image akhir tidak berisi node_modules.
# nginx:1.30.7-alpine3.24-slim: versi stable terbaru yang sudah menambal CVE Nginx 1.30.6,
# varian slim (tanpa curl, njs, dsb.), di Alpine 3.24 yang masih didukung. Menggantikan
# nginx:1.27.3-alpine (Alpine 3.20, sudah habis masa dukungannya).
FROM nginx:1.30.7-alpine3.24-slim

# Langkah ini masih sebagai root:
# - paket Alpine diperbarui ke versi yang sudah menambal CVE (temuan Trivy);
# - Nginx disiapkan berjalan tanpa root: baris "user" dihapus, pid dipindah ke /tmp,
#   dan folder cache (file sementara Nginx) diberikan ke user nginx.
RUN apk upgrade --no-cache \
    && sed -i -e '/^user /d' -e 's,^pid .*,pid /tmp/nginx.pid;,' /etc/nginx/nginx.conf \
    && chown -R nginx:nginx /var/cache/nginx

# Berkas konfigurasi dan hasil build milik root, jadi proses Nginx hanya bisa membacanya.
COPY --chown=root:root nginx.conf /etc/nginx/conf.d/default.conf
COPY --chown=root:root header-keamanan.conf /etc/nginx/header-keamanan.conf
COPY --chown=root:root --from=build /app/dist /usr/share/nginx/html

# Jalan sebagai user nginx (uid 101), bukan root.
USER nginx

# Port di atas 1024 bisa dibuka tanpa root.
EXPOSE 8080
