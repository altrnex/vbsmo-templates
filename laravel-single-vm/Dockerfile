FROM dunglas/frankenphp:1.12-php8.3-trixie AS build
RUN install-php-extensions pdo_mysql intl bcmath zip pcntl
COPY --from=node:24.20.0-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=oven/bun:1.4.5 /usr/local/bin/bun /usr/local/bin/bun
COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY package.json bun.lock ./
COPY apps/web/package.json apps/web/package.json
RUN bun install --frozen-lockfile
COPY apps/web/composer.json apps/web/composer.lock apps/web/
RUN cd apps/web && composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist
COPY apps/web apps/web
# The build generates the Wayfinder route helpers by booting the application, which needs a key but no database.
RUN cd apps/web && mkdir -p storage/framework/views storage/framework/cache storage/framework/sessions \
  && composer dump-autoload --optimize --no-dev --no-interaction \
  && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= bun run build \
  && UPLOADS_DIR=/data/uploads php artisan storage:link

FROM build AS runtime
# Keep the executable, PHP modules and their resolved ELF dependencies at their original paths.
RUN set -eu; mkdir /runtime; \
  for file in /usr/local/bin/frankenphp /usr/local/lib/php/extensions/*/*.so; do \
    cp --parents "$file" /runtime; \
    ldd "$file" > /tmp/deps; \
    ! grep -q 'not found' /tmp/deps || exit 1; \
    awk '/=> \// {print $3} /^[[:space:]]*\// {print $1}' /tmp/deps | while read -r lib; do \
      cp -L --parents "$(realpath "$(dirname "$lib")")/$(basename "$lib")" /runtime || exit 1; \
    done; \
  done

FROM gcr.io/distroless/cc-debian13:nonroot
COPY --from=runtime /runtime /
COPY --from=build /usr/local/etc/php/conf.d /usr/local/etc/php/conf.d
WORKDIR /app
COPY apps/web .
COPY --from=build /app/apps/web/vendor vendor
COPY --from=build /app/apps/web/bootstrap/cache bootstrap/cache
# The build stage supplies build/ and the storage link missing from the source copy.
COPY --from=build /app/apps/web/public public
COPY Caddyfile.app /etc/frankenphp/Caddyfile
COPY start.php .
ENV LARAVEL_STORAGE_PATH=/data/storage UPLOADS_DIR=/data/uploads APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr SESSION_DRIVER=database CACHE_STORE=file QUEUE_CONNECTION=sync \
    LD_LIBRARY_PATH=/usr/local/lib \
    APP_CONFIG_CACHE=/tmp/config.php APP_ROUTES_CACHE=/tmp/routes.php APP_EVENTS_CACHE=/tmp/events.php XDG_DATA_HOME=/tmp XDG_CONFIG_HOME=/tmp
EXPOSE 3000
USER 65532:65532
ENTRYPOINT ["/usr/local/bin/frankenphp", "php-cli", "/app/start.php"]
