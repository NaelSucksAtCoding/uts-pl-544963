# Image backend Laravel dengan FrankenPHP sebagai server aplikasi.
# Tidak ada nilai rahasia di file ini: APP_KEY, DB_PASSWORD, dll. diberikan
# lewat environment variable saat container dijalankan.
#
# Varian alpine dengan versi terkunci (FrankenPHP 1.14.1, PHP 8.3.37), bukan
# bookworm: paket OS jauh lebih sedikit, jadi celah keamanan yang terbawa juga sedikit.
FROM dunglas/frankenphp:1.14.1-php8.3.37-alpine

# Ekstensi PHP yang dibutuhkan (OPcache dan pdo_sqlite sudah tersedia di image dasar).
# Binary frankenphp membawa capability cap_net_bind_service supaya bisa membuka port 80.
# Aplikasi ini memakai port 8080, jadi capability itu dicabut (setcap -r).
# expose_php dimatikan supaya header X-Powered-By tidak membocorkan versi PHP.
RUN install-php-extensions pdo_mysql zip \
    && setcap -r /usr/local/bin/frankenphp \
    && echo "expose_php = Off" > "$PHP_INI_DIR/conf.d/zz-keamanan.ini"

WORKDIR /app

# Composer hanya dipakai saat build, lalu dihapus dari image.
COPY --from=composer:2.9.2 /usr/bin/composer /usr/bin/composer

# Salin composer.json dan composer.lock lebih dulu, lalu pasang dependency.
# Lapisan ini hanya dibangun ulang jika kedua file tersebut berubah,
# sehingga perubahan kode aplikasi tidak memicu composer install lagi.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --no-autoloader

# Kode aplikasi tetap milik root, jadi proses aplikasi tidak bisa mengubah kodenya sendiri.
COPY . .

# Hanya folder yang memang ditulis aplikasi yang diberikan ke www-data:
# storage (cache, sesi, view) dan bootstrap/cache (config:cache, route:cache).
COPY --chown=www-data:www-data storage storage
COPY --chown=www-data:www-data bootstrap/cache bootstrap/cache

RUN composer dump-autoload --no-dev --optimize \
    && chown -R www-data:www-data bootstrap/cache \
    && rm /usr/bin/composer

COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint && chmod +x /usr/local/bin/entrypoint \
    # Caddy menyimpan data dan konfigurasi otomatisnya di sini.
    && chown -R www-data:www-data /data/caddy /config/caddy

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_LOCALE=id \
    CACHE_STORE=file \
    LOG_CHANNEL=stdout \
    LOG_LEVEL=info

# Jalan sebagai www-data (uid 82), bukan root.
USER www-data

# Port di atas 1024 bisa dibuka tanpa root. 9180 untuk metrik Prometheus.
EXPOSE 8080 9180

ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
