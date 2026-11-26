#!/usr/bin/env bash
# Run ONCE after the first "docker compose up -d --build".
# Seeds demo data, then renames one company owner and one job seeker to the emails
# shown on the login pages (darian35@example.net / idietrich@example.com).
# The seeder makes random emails with Faker, so without this step the demo buttons would not work.
set -euo pipefail
cd "$(dirname "$0")"

# Safety: the seeder is not safe to run twice (it would duplicate vacancies and users).
COUNT="$(docker compose exec -T job-backoffice php artisan tinker --execute='echo App\Models\JobVacancy::withTrashed()->count();' | tr -dc '0-9')"
if [ "${COUNT:-0}" != "0" ]; then
  echo "The database already has $COUNT job vacancies, so it was seeded before. Stopping."
  exit 0
fi

echo "==> Seeding demo data"
docker compose exec -T job-backoffice php artisan db:seed --force

echo "==> Setting the demo emails used on the login pages"
docker compose exec -T job-backoffice php artisan tinker --execute='
$set = function (string $role, string $email) {
    if (App\Models\User::withTrashed()->where("email", $email)->exists()) { echo "$email already exists\n"; return; }
    $user = App\Models\User::where("role", $role)->orderBy("id")->first();
    if (! $user) { echo "No user with role $role found\n"; return; }
    $user->email = $email;
    $user->save();
    echo "Set $role (id {$user->id}) to $email\n";
};
$set("company-owner", "darian35@example.net");
$set("job-seeker", "idietrich@example.com");
'

echo "Done. All demo passwords are 12345678 (admin: admin@admin.com)."
