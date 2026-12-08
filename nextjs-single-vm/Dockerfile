FROM oven/bun:1.4.5 AS build
WORKDIR /app
COPY . .
RUN --mount=type=secret,id=app_env,target=/run/secrets/app_env \
  mkdir -p apps/web/public && bun install --frozen-lockfile && set -a && . /run/secrets/app_env && set +a && bun run build
RUN bun build --target bun apps/web/src/server/start.ts --outfile apps/web/src/server/start.mjs

FROM oven/bun:1.4.5-distroless
WORKDIR /app
COPY --from=build /app/apps/web/.next/standalone ./
COPY --from=build /app/apps/web/.next/static apps/web/.next/static
COPY --from=build /app/apps/web/public apps/web/public
COPY --from=build /app/apps/web/src/server/start.mjs apps/web/src/server/start.mjs
COPY --from=build /app/packages/db/drizzle packages/db/drizzle
ENV NODE_ENV=production
ENV HOSTNAME=0.0.0.0 PORT=3000
EXPOSE 3000
USER 65532:65532
# The distroless image supplies Bun as its entrypoint.
CMD ["apps/web/src/server/start.mjs", "apps/web/server.js"]
