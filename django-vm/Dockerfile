FROM python:3.14-slim AS build
COPY --from=oven/bun:1.4.5 /usr/local/bin/bun /usr/local/bin/bun
WORKDIR /app
COPY . .
RUN bun install --frozen-lockfile && python -m venv --without-pip apps/web/.venv \
  && sed -E '/^(ruff|djlint)==/d' apps/web/requirements.txt > /tmp/runtime-requirements.txt \
  && pip --python apps/web/.venv install --no-cache-dir -r /tmp/runtime-requirements.txt
RUN --mount=type=secret,id=app_env,target=/run/secrets/app_env \
  set -a && . /run/secrets/app_env && set +a \
  && bun run --cwd apps/web css:build && DJANGO_SECRET_KEY=collectstatic bun run build \
  && cp -rn apps/web/node_modules/lucide-static/icons apps/web/templates/ \
  && rm -rf apps/web/node_modules
# Copy the interpreter, standard library and every shared library resolved for native modules.
RUN set -eu; mkdir /runtime; \
  cp -a --parents /usr/local/bin/python /usr/local/bin/python3 /usr/local/bin/python3.14 /usr/local/lib/python3.14 /runtime; \
  rm -rf /runtime/usr/local/lib/python3.14/site-packages /runtime/usr/local/lib/python3.14/ensurepip; \
  rm -f /runtime/usr/local/lib/python3.14/lib-dynload/_tkinter.*.so; \
  find /runtime/usr/local/lib/python3.14 apps/web/.venv -type f -name '*.so' > /tmp/modules; \
  { echo /usr/local/bin/python3.14; cat /tmp/modules; } | xargs -n 1 ldd > /tmp/deps; \
  ! grep -q 'not found' /tmp/deps || exit 1; \
  awk '/=> \// {print $3} /^[[:space:]]*\// {print $1}' /tmp/deps | grep -v '^/app/' | sort -u | while read -r lib; do \
      cp -L --parents "$(realpath "$(dirname "$lib")")/$(basename "$lib")" /runtime || exit 1; \
    done

FROM gcr.io/distroless/cc-debian13:nonroot
COPY --from=build /runtime /
WORKDIR /app/apps/web
COPY --from=build /app/apps/web .
COPY start.py .
ENV VBSMO_PRODUCTION=1 PYTHONDONTWRITEBYTECODE=1 XDG_RUNTIME_DIR=/tmp
EXPOSE 8000
USER 65532:65532
ENTRYPOINT ["/app/apps/web/.venv/bin/python", "start.py"]
