# Vanguard Group — Deployment Guide

## Stack
- Ubuntu 22.04 LTS
- PHP 8.3 + FPM
- Laravel 11
- MySQL 8.0
- Redis 7
- Nginx
- Supervisor (queues)
- Let's Encrypt SSL

---

## 1. Server Setup

```bash
apt update && apt upgrade -y
apt install -y nginx php8.3 php8.3-fpm php8.3-mysql php8.3-redis \
  php8.3-mbstring php8.3-xml php8.3-zip php8.3-curl php8.3-gd \
  php8.3-imagick mysql-server-8.0 redis-server supervisor git unzip
```

## 2. MySQL Setup

```sql
CREATE DATABASE vanguard_group CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'vanguard'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON vanguard_group.* TO 'vanguard'@'localhost';
FLUSH PRIVILEGES;
```

Import schema:
```bash
mysql -u vanguard -p vanguard_group < database/schema.sql
```

## 3. Laravel App Deploy

```bash
cd /var/www
git clone https://github.com/vanguardgroup/platform.git vanguard
cd vanguard
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data /var/www/vanguard
chmod -R 755 /var/www/vanguard/storage
```

## 4. .env Configuration

```env
APP_NAME="Vanguard Group"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://vanguardgroup.in

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=vanguard_group
DB_USERNAME=vanguard
DB_PASSWORD=STRONG_PASSWORD

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1

MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=587
MAIL_USERNAME=info@vanguardgroup.in
MAIL_PASSWORD=EMAIL_PASSWORD

RAZORPAY_KEY_ID=rzp_live_XXXX
RAZORPAY_KEY_SECRET=XXXX
RAZORPAY_WEBHOOK_SECRET=XXXX

TELEGRAM_BOT_TOKEN=XXXX:XXXX
TELEGRAM_ADMIN_CHAT_ID=-XXXXXXXXX

LOG_CHANNEL=daily
LOG_LEVEL=error
```

## 5. Nginx Config

```nginx
server {
    listen 80;
    server_name vanguardgroup.in www.vanguardgroup.in;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name vanguardgroup.in www.vanguardgroup.in;

    ssl_certificate /etc/letsencrypt/live/vanguardgroup.in/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/vanguardgroup.in/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;

    root /var/www/vanguard/public;
    index index.php;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header X-XSS-Protection "1; mode=block";
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains";

    server_tokens off;
    client_max_body_size 10M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## 6. Supervisor (Queue Workers)

```ini
[program:vanguard-worker]
command=php /var/www/vanguard/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
directory=/var/www/vanguard
autostart=true
autorestart=true
user=www-data
numprocs=4
redirect_stderr=true
stdout_logfile=/var/log/vanguard-worker.log
```

```bash
supervisorctl reread
supervisorctl update
supervisorctl start vanguard-worker:*
```

## 7. Laravel Scheduler (Cron)

```bash
crontab -e
# Add:
* * * * * cd /var/www/vanguard && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled commands:
- `ProcessROIPayouts` — daily at 9:00 AM
- `ProcessWithdrawals` — Mon–Fri at 10:00 AM
- `ExpireDepositRequests` — hourly
- `SendInvestmentReminders` — weekly

## 8. Redis Setup

```bash
nano /etc/redis/redis.conf
# requirepass REDIS_STRONG_PASSWORD
# bind 127.0.0.1
systemctl restart redis
```

## 9. Let's Encrypt SSL

```bash
apt install certbot python3-certbot-nginx -y
certbot --nginx -d vanguardgroup.in -d www.vanguardgroup.in
certbot renew --dry-run
```

## 10. Scalability (100k+ Users)

| Component | Solution |
|-----------|----------|
| App servers | Horizontal scaling (Load Balancer + 3+ PHP nodes) |
| Database | MySQL Primary + 2 Read Replicas |
| Cache | Redis Cluster |
| Queue | Redis + 8+ Supervisor workers |
| File storage | AWS S3 / Cloudflare R2 for KYC docs, PDFs |
| CDN | Cloudflare for static assets |
| Monitoring | Laravel Telescope (dev), Sentry (prod), UptimeRobot |
| Backups | Automated daily DB dump to S3, 30-day retention |
