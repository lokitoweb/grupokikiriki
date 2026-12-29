#!/usr/bin/env bash
# Crea en el servidor el espacio de grupokikiriki.com: usuario, carpeta, base, PHP, Nginx, SSL y deploy key.
# Corre como root, una vez. No modifica archivos de otros sitios. Se puede repetir.
set -Eeuo pipefail
DOM=grupokikiriki.com; U=kikiriki; DB=db_kikiriki; BASE=/var/www/$DOM
POOL=/etc/php/8.2/fpm/pool.d/grupokikiriki.conf
SITE=/etc/nginx/sites-available/$DOM; LINK=/etc/nginx/sites-enabled/$DOM
CRED=/root/kikiriki-db.txt
trap 'echo "ERROR en la linea $LINENO. Copia todo este resultado y envialo."' ERR
[[ $EUID -eq 0 ]] || { echo "Corre como root"; exit 1; }
nginx -t

echo "== 1. Usuario y carpeta"
id $U >/dev/null 2>&1 || useradd --system --user-group --home-dir $BASE --no-create-home --shell /bin/bash $U
mkdir -p $BASE/app $BASE/acme $BASE/backups $BASE/.ssh
chown $U:$U $BASE $BASE/app $BASE/backups $BASE/.ssh
chmod 755 $BASE $BASE/app $BASE/acme; chmod 700 $BASE/backups $BASE/.ssh

echo "== 2. Base de datos"
if [[ ! -f $CRED ]]; then
  EXISTE="$(mysql -NBe "SELECT User FROM mysql.user WHERE User='$U'; SHOW DATABASES LIKE '$DB'")"
  [[ -z "$EXISTE" ]] || { echo "Ya existe la base o el usuario $U: no lo toco."; exit 1; }
  CLAVE="$(openssl rand -hex 24)"
  mysql <<SQL
CREATE DATABASE $DB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$U'@'localhost' IDENTIFIED BY '$CLAVE';
GRANT ALL PRIVILEGES ON $DB.* TO '$U'@'localhost';
SQL
  ( umask 077; printf 'DB_DATABASE=%s\nDB_USERNAME=%s\nDB_PASSWORD=%s\n' $DB $U "$CLAVE" > $CRED )
fi
mysql -NBe "SHOW GRANTS FOR '$U'@'localhost'"

echo "== 3. PHP propio"
if [[ ! -f $POOL ]]; then
  cat > $POOL <<CONF
[grupokikiriki]
user = $U
group = $U
listen = /run/php/grupokikiriki.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 2
pm.max_spare_servers = 4
pm.max_requests = 500
php_admin_value[upload_max_filesize] = 20M
php_admin_value[post_max_size] = 25M
php_admin_value[memory_limit] = 256M
php_admin_value[max_execution_time] = 60
CONF
  if php-fpm8.2 -t; then systemctl reload php8.2-fpm
  else rm -f $POOL; echo "PHP rechazo el cambio; lo deshice."; exit 1; fi
fi

activar_nginx() {
  ln -sfn $SITE $LINK
  if nginx -t; then systemctl reload nginx; sleep 3
  else rm -f $LINK $SITE; echo "Nginx rechazo el cambio; lo deshice. Los demas sitios siguen igual."; exit 1; fi
}

echo "== 4. Certificado SSL"
if [[ ! -f /etc/letsencrypt/live/$DOM/fullchain.pem ]]; then
  cat > $SITE <<CONF
server {
    listen 80;
    listen [::]:80;
    server_name $DOM www.$DOM;
    location ^~ /.well-known/acme-challenge/ { root $BASE/acme; }
    location / { return 404; }
}
CONF
  activar_nginx
  certbot certonly --webroot -w $BASE/acme --cert-name $DOM -d $DOM -d www.$DOM \
    --non-interactive --agree-tos --deploy-hook "systemctl reload nginx"
fi

echo "== 5. Nginx con HTTPS"
if ! grep -qs "listen 443" $SITE; then
  cat > $SITE <<'CONF'
server {
    listen 80;
    listen [::]:80;
    server_name grupokikiriki.com www.grupokikiriki.com;
    location ^~ /.well-known/acme-challenge/ { root /var/www/grupokikiriki.com/acme; }
    location / { return 301 https://grupokikiriki.com$request_uri; }
}

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name www.grupokikiriki.com;
    ssl_certificate /etc/letsencrypt/live/grupokikiriki.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/grupokikiriki.com/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;
    return 301 https://grupokikiriki.com$request_uri;
}

server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name grupokikiriki.com;
    ssl_certificate /etc/letsencrypt/live/grupokikiriki.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/grupokikiriki.com/privkey.pem;
    include /etc/letsencrypt/options-ssl-nginx.conf;

    root /var/www/grupokikiriki.com/app/public;
    index index.php;
    charset utf-8;
    client_max_body_size 25M;
    access_log /var/log/nginx/grupokikiriki.access.log;
    error_log /var/log/nginx/grupokikiriki.error.log;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt { access_log off; log_not_found off; }

    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_pass unix:/run/php/grupokikiriki.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 120;
    }

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        try_files $uri =404;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
CONF
  activar_nginx
fi

echo "== 6. Llave para leer el repositorio"
[[ -f $BASE/.ssh/id_ed25519 ]] || sudo -u $U ssh-keygen -q -t ed25519 -C "kikiriki@grupokikiriki.com" -f $BASE/.ssh/id_ed25519 -N ""

echo "== 7. Comprobacion"
for d in $DOM chatpro.pe group-cyp.com farmaciadermofarm.com tantapanaderia.com; do
  echo "$d -> $(curl -s -o /dev/null -m 15 -w '%{http_code}' https://$d || true)"
done
ls -la $BASE; ls -l /run/php/
echo "== LLAVE PUBLICA =="
cat $BASE/.ssh/id_ed25519.pub
echo "== FIN =="
