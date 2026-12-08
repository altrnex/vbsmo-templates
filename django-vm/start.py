import os
import secrets
import subprocess
import sys
from pathlib import Path

os.umask(0o077)
key_file = Path("/data/secret-key")
if not key_file.exists() or not key_file.stat().st_size:
    key_file.write_text(secrets.token_urlsafe(50) + "\n")
os.environ["DJANGO_SECRET_KEY"] = key_file.read_text().rstrip("\n")

subprocess.run([sys.executable, "manage.py", "migrate", "--noinput"], check=True)
os.execl(
    ".venv/bin/gunicorn",
    "gunicorn",
    "vibeissimo.wsgi",
    "--bind",
    "0.0.0.0:8000",
    "--workers",
    "2",
)
