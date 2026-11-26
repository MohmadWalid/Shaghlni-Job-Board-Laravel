#!/usr/bin/env bash
# Creates deploy/.env with random passwords, new APP_KEYs and sslip.io domains from the server's public IP.
set -euo pipefail
cd "$(dirname "$0")"

if [ -f .env ]; then
  echo ".env already exists. Delete it first if you really want a new one (this changes the DB password!)."
  exit 1
fi

# -4: force the IPv4 address (sslip.io names below are built from an IPv4 address)
IP="$(curl -4 -fsS https://ifconfig.me || curl -4 -fsS https://api.ipify.org)"
DASHED_IP="${IP//./-}"

rand_pass() { openssl rand -hex 20; }
app_key()   { echo "base64:$(openssl rand -base64 32)"; }

cat > .env <<EOF
APP_DOMAIN=job-app.${DASHED_IP}.sslip.io
BACKOFFICE_DOMAIN=job-backoffice.${DASHED_IP}.sslip.io

APP_APP_KEY=$(app_key)
BACKOFFICE_APP_KEY=$(app_key)

DB_DATABASE=shaghlni
DB_USERNAME=shaghlni
DB_PASSWORD=$(rand_pass)
DB_ROOT_PASSWORD=$(rand_pass)

GROQ_API_KEY=
GROQ_MODEL=llama-3.3-70b-versatile
EOF
chmod 600 .env

echo "Created .env"
echo "  Job app:     https://job-app.${DASHED_IP}.sslip.io"
echo "  Back office: https://job-backoffice.${DASHED_IP}.sslip.io"
echo
echo "Next: open .env and paste your Groq key after GROQ_API_KEY=   (nano .env)"
echo "Then: docker compose up -d --build"
