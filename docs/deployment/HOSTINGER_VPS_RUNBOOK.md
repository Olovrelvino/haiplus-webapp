# HAI+ Manual Deployment Runbook — Hostinger VPS (PowerShell + SSH)

Step-by-step, copy-paste commands for a first manual deploy of `main` to a Hostinger VPS, run
by hand (no CI/CD, no automation script). Every command block is labelled **[PowerShell —
lokal]** (your Windows machine) or **[SSH — VPS]** (once connected to the server) so the two
never get mixed up.

Placeholders used throughout — replace before running:

| Placeholder | Meaning |
|---|---|
| `<VPS_IP>` | the VPS's public IPv4 address, from hPanel |
| `<DOMAIN>` | e.g. `haiplus.id` or `app.haiplus.id` |
| `<DEPLOY_USER>` | a non-root Linux user you create in step 3, e.g. `deploy` |
| `<DB_NAME>`, `<DB_USER>`, `<DB_PASSWORD>` | MySQL credentials created in step 5, for this app only |
| `<APP_DIR>` | e.g. `/var/www/haiplus` |
| `<YOUR_EMAIL>` | for Let's Encrypt renewal notices |

This complements [`PRODUCTION_DEPLOYMENT.md`](PRODUCTION_DEPLOYMENT.md) in this same folder,
which has the full env var table and the reasoning behind each requirement (GD/WebP, the
scheduler, the queue). This runbook is the command sequence; that doc is the "why." Repo:
`https://github.com/olovrelvino-code/haiplus-webapp.git`, branch `main`.

Nothing in this document has been run against a real server — it is a guide for you to execute
by hand, in order, verifying each step before moving to the next.

### Your VPS is not bare — read this first

Confirmed: Ubuntu, SSH key + password already set up, you are currently connected as
`root@srv1767246`, and **this VPS already hosts other websites**. That changes the plan below
in four places, compared to a fresh server:

1. **No blanket `apt upgrade`.** On a box with other live sites, an unattended system-wide
   upgrade can bump a shared library or the default PHP those sites rely on. Section 3 only
   installs the new packages this app needs; take a VPS snapshot in hPanel first if you also
   want to run a full upgrade, and do that as its own, separate, deliberate step.
2. **Don't reinstall or re-secure what's already there.** Section 2 now checks for an
   existing Nginx/PHP/MySQL stack before anything else. If MySQL is already running, step 3
   skips installing it and — importantly — skips `mysql_secure_installation`, which would
   touch the shared root account every other site's database may depend on.
3. **PHP 8.3 installs alongside whatever version(s) are already there**, never replacing the
   system default. Every command for this app from here on calls the versioned binary
   `php8.3` explicitly (never a bare `php`), so another site's cron job or script that calls
   plain `php` keeps getting its own version.
4. **The firewall step only adds rules, never resets.** Before touching `ufw` at all, section
   2 lists every port already listened on, so nothing another site depends on gets cut off.

### Section 1 — already done

You already have SSH access as `root@srv1767246` with a key and a password in place, so the
original "generate a key, connect for the first time" step below is not needed. Pick up at
section 2 in your current root session.

---

## 2. Pemeriksaan OS dan konfigurasi VPS existing

**[SSH — VPS, as root]** confirm the OS (expected: Ubuntu, per your setup) and current load:

```bash
cat /etc/os-release
uname -a
nproc
free -h
df -h
```

Inventory what is **already** installed and running — do this before any install command in
section 3, since the result changes what you skip there:

```bash
php -v 2>/dev/null; update-alternatives --list php 2>/dev/null
nginx -v 2>&1; apache2 -v 2>&1
mysql --version 2>/dev/null; mariadb --version 2>/dev/null
node -v 2>/dev/null; npm -v 2>/dev/null
systemctl list-units --type=service --state=running | grep -Ei "nginx|apache|mysql|mariadb|php"
```

List the other sites already configured, so you never edit one of their files by mistake:

```bash
ls -1 /etc/nginx/sites-enabled/ 2>/dev/null
ls -1 /etc/apache2/sites-enabled/ 2>/dev/null
sudo mysql -e "SHOW DATABASES;" 2>/dev/null || mysql -e "SHOW DATABASES;"
crontab -l 2>/dev/null; ls /etc/cron.d/ 2>/dev/null
```

Check the firewall and every port already in use, **before** section 3 touches `ufw`:

```bash
sudo ufw status verbose
sudo ss -tulpn
```

If `ufw status` already says `active`, section 3's firewall block only adds new rules to it —
it does not reset or re-enable it. If any port above 80/443/22 is listed as `LISTEN` (another
site's app port, FTP, mail, a panel port, etc.), note it now so the firewall step in section 3
allows it explicitly instead of accidentally leaving it closed.

---

## 3. Keamanan server, firewall, dan instalasi dependencies

**[SSH — VPS, as root]** create a non-root deploy user for this app (stop using the root shell
for this app's day-to-day work from here on — other sites' own operators/crons are untouched):

```bash
apt update   # refreshes package lists only; see "no blanket apt upgrade" note above
adduser <DEPLOY_USER>
usermod -aG sudo <DEPLOY_USER>
mkdir -p /home/<DEPLOY_USER>/.ssh
cp ~/.ssh/authorized_keys /home/<DEPLOY_USER>/.ssh/authorized_keys 2>/dev/null || true
chown -R <DEPLOY_USER>:<DEPLOY_USER> /home/<DEPLOY_USER>/.ssh
chmod 700 /home/<DEPLOY_USER>/.ssh && chmod 600 /home/<DEPLOY_USER>/.ssh/authorized_keys
```

**[PowerShell — lokal]** open a second connection as the new user to confirm it works *before*
doing anything that could affect root access:

```powershell
ssh <DEPLOY_USER>@<VPS_IP>
```

**[SSH — VPS, root session]** firewall — additive only, matching what section 2 found. If
`ufw` was already `active`, drop the `ufw --force enable` line (it's already enabled); always
re-allow every pre-existing port you noted in section 2 alongside the new ones:

```bash
apt install -y ufw fail2ban
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
# ufw allow <OTHER_SITE_PORT>/tcp   # repeat for every port section 2 found already listening
ufw enable   # skip this line entirely if `ufw status` in section 2 already said "active"
systemctl enable --now fail2ban
```

Leave root SSH login and password auth as they are for now — hardening `sshd_config`
(`PermitRootLogin no`, `PasswordAuthentication no`) is good practice, but on a VPS already
running other sites it's worth doing as its own deliberate step once you've confirmed nothing
else (another operator, a script, a panel integration) depends on the current root access.
If you do it, confirm the `<DEPLOY_USER>` login above works first, then:

```bash
sed -i 's/^#\?PermitRootLogin.*/PermitRootLogin no/' /etc/ssh/sshd_config
sed -i 's/^#\?PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config
systemctl restart ssh
```

**[SSH — VPS, as `<DEPLOY_USER>`]** install only what section 2 showed is missing. PHP 8.3
installs *alongside* any existing PHP version — it never changes the system default:

```bash
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
    php8.3-curl php8.3-bcmath php8.3-intl php8.3-gd php8.3-zip php8.3-common

# Confirm GD has WebP support (RewardImage.php aborts without it) — see PRODUCTION_DEPLOYMENT.md §1
php8.3 -r "var_dump(function_exists('imagewebp'));"

# Confirm installing 8.3 did NOT change another site's default `php` — compare to section 2's output
php -v
update-alternatives --list php 2>/dev/null
# If the default changed and another site relies on the old one:
#   sudo update-alternatives --set php /usr/bin/phpX.Y   (the version section 2 showed as default)
```

```bash
sudo apt install -y nginx git unzip   # skip nginx if section 2 already showed it running

curl -sS https://getcomposer.org/installer | php8.3
sudo mv composer.phar /usr/local/bin/composer
```

Node — scoped to this one deploy user via `nvm`, so it can't change what another site's Node
process expects:

```bash
curl -o- https://raw.githubusercontent.com/nvm-sh/nvm/v0.40.1/install.sh | bash
source ~/.bashrc
nvm install 20
node -v && npm -v
```

MySQL — only if section 2 showed none already running. **If MySQL/MariaDB is already
installed, skip this entire block, including `mysql_secure_installation`** — re-running it
against a database server other sites already use can change the shared root account's
password or auth settings and break their access:

```bash
sudo apt install -y mysql-server
sudo mysql_secure_installation
```

Answer that prompt's questions interactively (set a strong root MySQL password, remove
anonymous users, disallow remote root login, remove the test database) — **only when this is
a brand-new MySQL install**, per the note above.

---

## 4. Konfigurasi akses GitHub dan clone repository

**[SSH — VPS, as `<DEPLOY_USER>`]** generate a key dedicated to this one repo and register it
as a **read-only Deploy Key** (not a personal SSH key) — this way the VPS can only ever pull
this one repository, nothing else on your GitHub account:

```bash
ssh-keygen -t ed25519 -C "haiplus-vps-deploy" -f ~/.ssh/haiplus_deploy -N ""
cat ~/.ssh/haiplus_deploy.pub
```

Copy the printed key. In GitHub: **repo → Settings → Deploy keys → Add deploy key**, paste it,
leave "Allow write access" **unchecked** (read-only is enough — this VPS only ever pulls).

```bash
cat <<'EOF' >> ~/.ssh/config
Host github.com
    HostName github.com
    User git
    IdentityFile ~/.ssh/haiplus_deploy
    IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config
ssh -T git@github.com   # expect: "Hi olovrelvino-code/haiplus-webapp! You've successfully authenticated..."
```

```bash
sudo mkdir -p <APP_DIR>
sudo chown <DEPLOY_USER>:<DEPLOY_USER> <APP_DIR>
git clone --branch main git@github.com:olovrelvino-code/haiplus-webapp.git <APP_DIR>
cd <APP_DIR>
git log -1 --oneline   # confirm this matches the commit you reviewed locally (currently d52e975 / tag v1.0.0)
```

---

## 5. Setup database dan `.env` production

**[SSH — VPS]** create a dedicated database and user (never reuse credentials from another
site on the same server):

```bash
sudo mysql -u root -p
```

```sql
CREATE DATABASE <DB_NAME> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '<DB_USER>'@'localhost' IDENTIFIED BY '<DB_PASSWORD>';
GRANT ALL PRIVILEGES ON <DB_NAME>.* TO '<DB_USER>'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

```bash
cd <APP_DIR>
cp .env.example .env
nano .env
```

Set at minimum (full rationale for each in `PRODUCTION_DEPLOYMENT.md` §2):

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<DOMAIN>
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<DB_NAME>
DB_USERNAME=<DB_USER>
DB_PASSWORD=<DB_PASSWORD>

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true

QUEUE_CONNECTION=sync

MAIL_MAILER=smtp
MAIL_HOST=<SMTP_HOST>
MAIL_PORT=587
MAIL_USERNAME=<SMTP_USERNAME>
MAIL_PASSWORD=<SMTP_PASSWORD>
MAIL_FROM_ADDRESS=<SMTP_FROM_ADDRESS>

HAI_PHASE2_PIC_APPROVED=false
HAI_PHASE2_REWARDS_ENABLED=false
HAI_PHASE2_REDEMPTIONS_ENABLED=false
HAI_PHASE2_VOUCHERS_ENABLED=false
```

Fill in every other `HAI_*` program/registration/leaderboard variable from the real program
configuration — leave none blank (see the table in `PRODUCTION_DEPLOYMENT.md` §2 for what
each one controls).

```bash
chmod 600 .env
```

---

## 6. Instalasi dependencies, build, backup, dan migration

**[SSH — VPS]**

```bash
cd <APP_DIR>
php8.3 /usr/local/bin/composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

```bash
php8.3 artisan key:generate
```

No backup is needed for this very first migration (the database was just created empty in
step 5). From the **second** deploy onward, always run this before `migrate --force`:

```bash
mkdir -p ~/backups
mysqldump --single-transaction -u <DB_USER> -p <DB_NAME> | gzip > ~/backups/haiplus-$(date +%Y%m%d%H%M%S).sql.gz
```

```bash
php8.3 artisan migrate --force
```

Confirm no destructive statement ran — both migrations shipped in this release only add
nullable columns (`rewards.image_path/image_url/info/how_to_use/terms`,
`users.force_password_change`); see `PRODUCTION_DEPLOYMENT.md` §5 for the full statement.

```bash
php8.3 artisan db:seed --class=Database\\Seeders\\DatabaseSeeder --force
```

Only if the real production program/admin data needs seeding through your own idempotent
seeder — **never** run `RewardsDemoSeeder` here; it is guarded to the local environment and
is not invoked by `DatabaseSeeder`, by design.

---

## 7. Storage permissions, scheduler, dan queue worker

**[SSH — VPS]**

```bash
sudo chown -R <DEPLOY_USER>:www-data <APP_DIR>
sudo find <APP_DIR>/storage <APP_DIR>/bootstrap/cache -type d -exec chmod 2775 {} \;
sudo find <APP_DIR>/storage <APP_DIR>/bootstrap/cache -type f -exec chmod 664 {} \;
cd <APP_DIR>
php8.3 artisan storage:link
```

Scheduler — **required**, `hai:phase2-tick` (every 15 min) and `hai:maintenance` (every
minute, handles data retention/erasure) never run without this:

```bash
crontab -e
```

Add this single line:

```cron
* * * * * cd <APP_DIR> && php8.3 artisan schedule:run >> /dev/null 2>&1
```

Queue — this runbook set `QUEUE_CONNECTION=sync` in step 5 (simplest: the one queued
notification, password reset, sends inline, no worker to supervise). If you instead chose
`database`, install and enable a worker via Supervisor:

```bash
sudo apt install -y supervisor
sudo tee /etc/supervisor/conf.d/haiplus-worker.conf > /dev/null <<EOF
[program:haiplus-worker]
process_name=%(program_name)s_%(process_num)02d
command=php8.3 <APP_DIR>/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=<DEPLOY_USER>
numprocs=1
redirect_stderr=true
stdout_logfile=<APP_DIR>/storage/logs/worker.log
EOF
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start haiplus-worker:*
```

---

## 8. Konfigurasi web server, domain/subdomain, DNS, dan SSL

**DNS** — in hPanel (or wherever `<DOMAIN>`'s nameservers point), add an **A record**:
`<DOMAIN>` (or the chosen subdomain) → `<VPS_IP>`. Propagation can take a few minutes to a
few hours; confirm with `nslookup <DOMAIN>` from PowerShell before continuing.

Before adding anything, confirm `<DOMAIN>` isn't already claimed by one of the other sites you
listed in section 2 (`grep -rl "<DOMAIN>" /etc/nginx/sites-enabled/`) — this adds a new vhost
file, it never edits an existing one.

**[SSH — VPS]** Nginx vhost, document root `public/` (required — never the repo root). This
uses the shared `php8.3-fpm` pool (`www-data`), consistent with a typical multi-site Ubuntu
box; if another site already runs its own isolated FPM pool as its own Linux user, you can
mirror that here with a dedicated pool file under `/etc/php/8.3/fpm/pool.d/` instead of the
default `www` pool — optional, not required for this to work correctly:

```bash
sudo tee /etc/nginx/sites-available/haiplus > /dev/null <<'EOF'
server {
    listen 80;
    server_name <DOMAIN>;
    root <APP_DIR>/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param HTTPS on;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF
sudo ln -s /etc/nginx/sites-available/haiplus /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

SSL — hPanel may offer a one-click Let's Encrypt issuance under **Websites → SSL** for this
domain; if that option isn't available for a bare VPS vhost, issue it manually:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d <DOMAIN> -m <YOUR_EMAIL> --agree-tos --redirect
sudo systemctl status certbot.timer   # confirm auto-renewal is scheduled
```

`certbot --nginx --redirect` rewrites the vhost above to force HTTPS and adds the matching
`listen 443 ssl` block automatically.

---

## 9. Smoke test dan monitoring production

**[SSH — VPS]** cache config/routes/views now that `.env` and code are final for this deploy:

```bash
cd <APP_DIR>
php8.3 artisan config:cache && php8.3 artisan route:cache && php8.3 artisan view:cache
sudo systemctl reload php8.3-fpm
```

```bash
curl -I https://<DOMAIN>/
curl -i https://<DOMAIN>/api/csrf-cookie   # expect HTTP/2 204
```

**[PowerShell — lokal]** from your machine, confirm it's reachable publicly over HTTPS with a
valid certificate, then log in through the browser as an existing admin and confirm
`/admin/dashboard` loads and `/admin/rewards` shows the "Coming Soon" card (not an error —
confirms the Phase 2 flags are correctly closed):

```powershell
curl.exe -I https://<DOMAIN>/
```

Minimal monitoring for an MVP on a single VPS:

```bash
tail -f <APP_DIR>/storage/logs/laravel.log
sudo tail -f /var/log/nginx/error.log
sudo systemctl status php8.3-fpm nginx mysql fail2ban
df -h   # disk headroom, especially storage/app/public for reward/voucher images
```

Consider a free external uptime check (e.g. a ping monitor against `https://<DOMAIN>/api/csrf-cookie`,
which should always return `204` for a healthy app) so a crash is noticed without logging in.

---

## 10. Prosedur update melalui GitHub dan rollback

**Update** (subsequent deploys) — **[SSH — VPS]**:

```bash
cd <APP_DIR>
mysqldump --single-transaction -u <DB_USER> -p <DB_NAME> | gzip > ~/backups/haiplus-$(date +%Y%m%d%H%M%S).sql.gz
git fetch origin
git log --oneline HEAD..origin/main   # review exactly what's about to land before applying it
git checkout main
git reset --hard origin/main
php8.3 /usr/local/bin/composer install --no-dev --optimize-autoloader
npm ci && npm run build
php8.3 artisan migrate --force
php8.3 artisan config:cache && php8.3 artisan route:cache && php8.3 artisan view:cache
sudo systemctl reload php8.3-fpm
```

Then repeat the smoke test in section 9.

**Rollback** — **[SSH — VPS]**, if the deploy just applied turns out broken:

```bash
cd <APP_DIR>
php8.3 artisan config:clear
git fetch --tags origin
git checkout v1.0.0   # or whichever tag was live immediately before this deploy
php8.3 /usr/local/bin/composer install --no-dev --optimize-autoloader
npm ci && npm run build
php8.3 artisan config:cache && php8.3 artisan route:cache && php8.3 artisan view:cache
sudo systemctl reload php8.3-fpm
```

If the broken deploy's migrations must also be undone, restore the `.sql.gz` dump taken
immediately before that deploy rather than running `migrate:rollback` against live data (see
`PRODUCTION_DEPLOYMENT.md` §9 for why — both migrations in this release are additive, so they
can also be left applied safely alongside the rolled-back code if a full restore isn't
warranted).
