# Deploy Shaghlni on Oracle Cloud (Always Free)

Everything runs on **one free Arm VM (1 OCPU / 3 GB RAM)** with Docker Compose:

```
Internet ──► Caddy (HTTPS, ports 80/443)
               ├─► job-app          (job seeker portal)
               └─► job-backoffice   (admin + company owners, runs the migrations)
             job-app-worker  (queue:work → Groq AI scoring)
             db              (MariaDB 11, data in a Docker volume)
```

Free HTTPS addresses come from **sslip.io** (it turns your server IP into a domain name):
`https://job-app.<your-ip-with-dashes>.sslip.io` and `https://job-backoffice.<...>.sslip.io`

---

## Step 0: Add these files to your repo (on your PC, once)

Copy into your project and push to GitHub:

| File | What it is |
|---|---|
| `deploy/` (this folder) | Docker, Caddy and the scripts |
| `.dockerignore` (repo root) | Keeps `.env`, `vendor/`, `node_modules/` out of the images |
| `.gitignore` (repo root) | One new line: `deploy/.env` |
| `job-app/bootstrap/app.php`, `job-backoffice/bootstrap/app.php` | One new line each: `trustProxies(at: '*')`, because the apps now sit behind Caddy |

```bash
git add deploy .dockerignore .gitignore job-app/bootstrap/app.php job-backoffice/bootstrap/app.php
git commit -m "Add Oracle Cloud deployment (Docker Compose + Caddy)"
git push
```

## Step 1: Oracle Console (clicks)

Follow **[ORACLE-CONSOLE-STEPS.md](ORACLE-CONSOLE-STEPS.md)**: sign up, create the Arm VM, open ports 80/443, connect with SSH.

## Step 2: On the server (copy and paste)

```bash
# 1. Get the code
git clone https://github.com/MohmadWalid/Shaghlni-Job-Board-Laravel.git ~/shaghlni
cd ~/shaghlni/deploy

# 2. Firewall + Docker + daily backup (takes ~5 min)
bash setup-server.sh
exit            # log out, then SSH in again (needed for Docker permissions)
```

```bash
cd ~/shaghlni/deploy

# 3. Create the settings file (random passwords + keys + your domains)
./make-env.sh
nano .env       # paste your Groq key after GROQ_API_KEY=  → Ctrl+O, Enter, Ctrl+X

# 4. Build and start everything (first build: ~10-15 min)
docker compose up -d --build

# 5. Wait until all are "healthy"/"running"
docker compose ps

# 6. Add demo data (ONCE)
./seed-demo.sh
```

Open the two addresses that `make-env.sh` printed. Done.

---

## Everyday commands

| Task | Command (inside `~/shaghlni/deploy`) |
|---|---|
| See status | `docker compose ps` |
| See logs | `docker compose logs -f job-app` (or `job-backoffice`, `job-app-worker`, `caddy`) |
| Deploy new code | `git pull && docker compose up -d --build` |
| Backup now | `./backup.sh` (files are in `~/backups`) |
| Restore a backup | `gunzip -c ~/backups/FILE.sql.gz \| docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"'` |
| Memory use | `docker stats --no-stream` and `free -h` |

**Copy backups off the server** once in a while (from your PC):
`scp -i <key> ubuntu@<IP>:~/backups/*.sql.gz .`
If Oracle ever deletes the VM, the backups on it are gone too.

**Changed CSS/JS?** The built files in `public/build` are used as-is. Run `npm run build` on your PC and commit before deploying.

---

## If something goes wrong

| Problem | Fix |
|---|---|
| Site doesn't load at all | Check both firewalls: the Oracle Security List (80 + 443) **and** `sudo iptables -L INPUT -n` on the VM |
| HTTPS error / "too many certificates" in `docker compose logs caddy` | sslip.io is shared by many people, so Let's Encrypt limits can be hit. Wait a few hours, or get a free name at duckdns.org, put it in `.env` (`APP_DOMAIN`, `BACKOFFICE_DOMAIN`), and run `docker compose up -d`. Don't delete the `caddy-data` volume: it holds your certificates. |
| `job-backoffice` stays "unhealthy" | `docker compose logs job-backoffice`: usually a migration error or a wrong DB password |
| AI score never appears | `docker compose logs job-app-worker`: check the Groq key in `.env`, then `docker compose up -d` |
| Changed `.env` | `docker compose up -d` (recreates the containers with the new values) |

**Never** run `./make-env.sh` again on a working server (it would create new DB passwords that don't match the existing database) and **never** commit `deploy/.env`.

## Keep the VM from being reclaimed

Oracle can take back Always Free VMs that look idle for 7 days (CPU, network **and** memory all under 20%). With 3 GB RAM, this stack normally uses well over 20% memory. After the first week, check **Memory Utilization** in the Console (see step 5 of the Oracle guide), and log in to the Console about once a month.
