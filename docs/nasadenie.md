# Nasadenie

Rovnaký vzor ako cinedex — Docker Compose, SQLite, zero-downtime cez dvojicu web/php.

## Prvé spustenie

```bash
cp .env.production.example .env.production
```

V `.env.production` doplň `APP_KEY` (vygeneruj `echo "base64:$(openssl rand -base64 32)"`).

```bash
docker compose -f docker-compose.prod.yml up -d --build
```

```bash
docker compose -f docker-compose.prod.yml exec php php artisan client:create "Prvý klient" --admin
```

Appka počúva na `127.0.0.1:8083` (a `127.0.0.1:8084` ako záložný pár) — teda iba z toho istého počítača. Pred ňou je na serveri hostový nginx s TLS: obsah [deploy/nginx-host.conf](../deploy/nginx-host.conf) ide do `/etc/nginx/sites-available/metrics.mesiarm.sk` (+ symlink do `sites-enabled`), potom `certbot --nginx -d metrics.mesiarm.sk --redirect`.

## Aktualizácia

Server má vlastný bare git repozitár `/opt/event-logger-api.git`. Hook [deploy/post-receive](../deploy/post-receive) po prijatí vetvy `main` rozbalí kód do `/opt/event-logger-api`, zostaví obrazy a obnoví kontajnery. `.env.production` a databáza ostávajú.

### Bez výpadku

Web a PHP bežia dvakrát: `web` + `php` na porte 8083 a `web2` + `php2` na porte 8084. Nasadenie ich obnovuje po jednej dvojici a nginx na serveri zatiaľ posiela požiadavky druhej (upstream v `deploy/nginx-host.conf` má druhý port ako `backup`). Zmeny v databáze musia byť také, aby s nimi vedela chvíľu pracovať aj predošlá verzia (pridávať, nie mazať).

Zmenený hook treba na server nakopírovať ručne:

```bash
scp deploy/post-receive root@2.28.79.172:/opt/event-logger-api.git/hooks/post-receive
```

```bash
git push produkcia main
```

Nastavenie na novom počítači:

```bash
git remote add produkcia root@2.28.79.172:/opt/event-logger-api.git
git config core.sshCommand "ssh -i ~/.ssh/id_hetzner"
```

Nastavenie na novom serveri:

```bash
git init --bare --initial-branch=main /opt/event-logger-api.git
cp deploy/post-receive /opt/event-logger-api.git/hooks/post-receive
chmod +x /opt/event-logger-api.git/hooks/post-receive
```

## Záloha databázy

SQLite databáza žije v Docker volume `event-logger-prod_storage` (`storage/db/database.sqlite`). Zálohuj periodicky mimo server, napr.:

```bash
docker compose -f docker-compose.prod.yml cp php:/app/storage/db/database.sqlite ./zaloha-$(date +%F).sqlite
```
