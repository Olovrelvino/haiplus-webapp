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

---

## 1. Akses Hostinger hPanel dan koneksi SSH

In hPanel: **VPS → your VPS → Overview** to find `<VPS_IP>` and confirm the OS template. Under
**SSH Access**, either note the root password hPanel generated, or (recommended) add your own
public key so you never type a password over the wire.

**[PowerShell — lokal]** generate a dedicated key for this server (skip if you already have one
you intend to reuse):

```powershell
ssh-keygen -t ed25519 -C "haiplus-vps" -f "$HOME\.ssh\haiplus_vps"
Get-Content "$HOME\.ssh\haiplus_vps.pub"
```

Paste the printed public key into hPanel → **SSH Access → Manage SSH Keys** (or, if that
option isn't available on your plan, continue with the root password and move key-based auth
into step 3 instead).

**[PowerShell — lokal]** first connection:

```powershell
ssh -i "$HOME\.ssh\haiplus_vps" root@<VPS_IP>
```

Accept the host-key fingerprint prompt (first connection only) and confirm you land in a root
shell on the VPS. From here on, blocks marked **[SSH — VPS]** run inside this session.

---

## 2. Pemeriksaan OS dan konfigurasi VPS existing

**[SSH — VPS]** — confirm the OS and package manager before assuming `apt` below; adapt to
`dnf`/`yum` if this prints an RHEL-family OS (AlmaLinux/CentOS) instead of Ubuntu/Debian:

```bash
cat /etc/os-release
uname -a
nproc
free -h
df -h
```

Check whether PHP, Nginx, or MySQL are already installed (a fresh Hostinger VPS template is
usually bare, but confirm rather than assume — a pre-installed stack changes step 3/4):

```bash
php -v 2>/dev/null; nginx -v 2>&1; mysql --version 2>/dev/null
systemctl list-units --type=service --state=running | grep -Ei "nginx|apache|mysql|mariadb|php"
```

The rest of this runbook assumes **Ubuntu 22.04/24.04 LTS** (the common Hostinger VPS default)
and a bare server. Substitute `dnf` for `apt` and the matching repo/package names if step 2
shows something else.

---

## 3. Keamanan server, firewall, dan instalasi dependencies

**[SSH — VPS]** update the system and create a non-root deploy user first (stop using the
root shell for day-to-day work from here on):

```bash
apt update && apt upgrade -y
adduser <DEPLOY_USER>
usermod -aG sudo <DEPLOY_USER>
mkdir -p /home/<DEPLOY_USER>/.ssh
cp ~/.ssh/authorized_keys /home/<DEPLOY_USER>/.ssh/authorized_keys 2>/dev/null || true
chown -R <DEPLOY_USER>:<DEPLOY_USER> /home/<DEPLOY_USER>/.ssh
chmod 700 /home/<DEPLOY_USER>/.ssh && chmod 600 /home/<DEPLOY_USER>/.ssh/authorized_keys
```

**[PowerShell — lokal]** open a second connection as the new user to confirm it works *before*
locking root out:

```powershell
ssh -i "$HOME\.ssh\haiplus_vps" <DEPLOY_USER>@<VPS_IP>
```

**[SSH — VPS, back in the root session]** only once the `<DEPLOY_USER>` login above is
confirmed working — harden SSH and enable the firewall:

```bash
sed -i 's/^#\?PermitRootLogin.*/PermitRootLogin no/' /etc/ssh/sshd_config
sed -i 's/^#\?PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config
systemctl restart ssh

apt install -y ufw fail2ban
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable
systemctl enable --now fail2ban
```

From this point, always connect as `<DEPLOY_USER>` and `sudo` when root is needed — the
`root@<VPS_IP>` session above should no longer work for a new connection.

**[SSH — VPS, as `<DEPLOY_USER>`]** install the stack (PHP 8.3 with the extensions this repo
actually needs, MySQL, Nginx, Composer, Node 20, Git):

```bash
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
    php8.3-curl php8.3-bcmath php8.3-intl php8.3-gd php8.3-zip php8.3-common

# Confirm GD has WebP support (RewardImage.php aborts without it) — see PRODUCTION_DEPLOYMENT.md §1
php -r "var_dump(function_exists('imagewebp'));"

sudo apt install -y mysql-server nginx git unzip

curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
node -v && npm -v
```

```bash
sudo mysql_secure_installation
```

Answer that prompt's questions interactively (set a strong root MySQL password, remove
anonymous users, disallow remote root login, remove the test database).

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
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

```bash
php artisan key:generate
```

No backup is needed for this very first migration (the database was just created empty in
step 5). From the **second** deploy onward, always run this before `migrate --force`:

```bash
mkdir -p ~/backups
mysqldump --single-transaction -u <DB_USER> -p <DB_NAME> | gzip > ~/backups/haiplus-$(date +%Y%m%d%H%M%S).sql.gz
```

```bash
php artisan migrate --force
```

Confirm no destructive statement ran — both migrations shipped in this release only add
nullable columns (`rewards.image_path/image_url/info/how_to_use/terms`,
`users.force_password_change`); see `PRODUCTION_DEPLOYMENT.md` §5 for the full statement.

```bash
php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder --force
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
php artisan storage:link
```

Scheduler — **required**, `hai:phase2-tick` (every 15 min) and `hai:maintenance` (every
minute, handles data retention/erasure) never run without this:

```bash
crontab -e
```

Add this single line:

```cron
* * * * * cd <APP_DIR> && php artisan schedule:run >> /dev/null 2>&1
```

Queue — this runbook set `QUEUE_CONNECTION=sync` in step 5 (simplest: the one queued
notification, password reset, sends inline, no worker to supervise). If you instead chose
`database`, install and enable a worker via Supervisor:

```bash
sudo apt install -y supervisor
sudo tee /etc/supervisor/conf.d/haiplus-worker.conf > /dev/null <<EOF
[program:haiplus-worker]
process_name=%(program_name)s_%(process_num)02d
command=php <APP_DIR>/artisan queue:work --sleep=3 --tries=3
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

**[SSH — VPS]** Nginx vhost, document root `public/` (required — never the repo root):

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
php artisan config:cache && php artisan route:cache && php artisan view:cache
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
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl reload php8.3-fpm
```

Then repeat the smoke test in section 9.

**Rollback** — **[SSH — VPS]**, if the deploy just applied turns out broken:

```bash
cd <APP_DIR>
php artisan config:clear
git fetch --tags origin
git checkout v1.0.0   # or whichever tag was live immediately before this deploy
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo systemctl reload php8.3-fpm
```

If the broken deploy's migrations must also be undone, restore the `.sql.gz` dump taken
immediately before that deploy rather than running `migrate:rollback` against live data (see
`PRODUCTION_DEPLOYMENT.md` §9 for why — both migrations in this release are additive, so they
can also be left applied safely alongside the rolled-back code if a full restore isn't
warranted).
