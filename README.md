# Shaghlni
 
A job board built with Laravel 12. Job seekers apply for jobs, and companies manage their vacancies and applicants.

It has two Laravel apps that share one database: 
- **job-app**: the portal for job seekers
- **job-backoffice**: the panel for admins and company owners
 
## Features
 
- Search jobs by title, location, or company, and filter by type
- Apply with a PDF resume and track the application status
- Three roles: admin, company owner, and job seeker
- AI score and feedback for each application, run in the background with Laravel Queues
- Dashboard with basic analytics
 
## Tech
 
Laravel 12, PHP 8.4, MariaDB, Blade, Tailwind CSS, Alpine.js, Groq API (GPT-OSS 120B), Docker
 
## Architecture

The app runs on Docker Compose:

![Shaghlni on Docker Compose](docs/shaghlni_docker.png)

Kubernetes design (the dashed parts are still planned):

![Shaghlni Kubernetes design](docs/shaghlni_kubernetes.png)

## Run it locally
 
You need PHP 8.4, Composer, and MariaDB.
 
1. Create an empty database.
2. In both `job-app` and `job-backoffice`, run:
 
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
 
3. In both `.env` files, set the same database name, user, and password. In `job-app/.env`, also add your `GROQ_API_KEY`.
4. In `job-backoffice`, create the tables and demo data, then start the app:
 
   ```bash
   php artisan migrate --seed
   php artisan serve --port=8001
   ```
 
5. In `job-app`, start the app and the queue worker in two terminals:
 
   ```bash
   php artisan serve --port=8000
   php artisan queue:work
   ```
 
Log in to the back office with `admin@admin.com` / `12345678` (demo data only).
 
## Docs
 
- [Database ERD](docs/ERD.PDF)
- [Job seeker flow](docs/Job_Seeker_Flow.pdf)
- [Employer and admin flow](docs/Employer%26Admin_Flow.pdf)
 
