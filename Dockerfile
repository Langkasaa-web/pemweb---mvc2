FROM dunglas/frankenphp:1-php8.4-alpine AS base

WORKDIR /app

# Pakai pengaturan produksi PHP dan aktifkan cURL untuk Vercel Blob.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
RUN install-php-extensions curl

FROM base AS runtime

COPY Caddyfile /etc/caddy/Caddyfile
COPY . /app

ENV PORT=80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
