#!/usr/bin/env bash
# Instalacion limpia en grupokikiriki.com (despues de crear-sitio.sh). Como root. Se puede repetir.
set -Eeuo pipefail
DOM=grupokikiriki.com; U=kikiriki; DB=db_kikiriki; BASE=/var/www/$DOM; APP=$BASE/app
CRED=/root/kikiriki-db.txt; EMAIL="${1:?Falta el correo del Super Admin}"
trap 'echo "ERROR en la linea $LINENO. Copia todo este resultado y envialo."' ERR
[[ $EUID -eq 0 && -f $CRED ]] || { echo "Corre como root, despues de crear el sitio."; exit 1; }
como() { sudo -u $U -H bash -c "cd $APP && $*"; }

echo "== 1. Codigo"
sudo -u $U -H ssh -o StrictHostKeyChecking=accept-new -T git@github.com 2>&1 | head -3 || true
if [[ ! -d $APP/.git ]]; then
  como "git ls-remote --exit-code --heads git@github.com:lokitoweb/grupokikiriki.git production" >/dev/null \
    || { echo "GitHub todavia no aprueba las pruebas (no hay rama production). No se instalo nada."; exit 1; }
  como "git clone -q -b production git@github.com:lokitoweb/grupokikiriki.git ."
fi
como "git log --oneline -1"

echo "== 2. Configuracion propia (.env)"
if [[ ! -f $APP/.env ]]; then
  install -m 600 -o $U -g $U $APP/.env.production.example $APP/.env.nuevo
  poner() { sed -i "s|^$1=.*|$1=$2|" $APP/.env.nuevo; }
  poner APP_NAME '"Grupo Kikiriki"'
  poner APP_URL https://$DOM
  poner APP_DOMAIN $DOM
  poner LOGIN_EMAIL_DOMAIN $DOM
  poner SANCTUM_STATEFUL_DOMAINS $DOM,www.$DOM
  poner INSTALLER_ENABLED false
  poner CACHE_PREFIX kikiriki_
  poner MAIL_FROM_ADDRESS no-reply@$DOM
  while IFS='=' read -r K V; do poner "$K" "$V"; done < $CRED
  chown $U:$U $APP/.env.nuevo; chmod 600 $APP/.env.nuevo
  mv $APP/.env.nuevo $APP/.env
fi

echo "== 3. Permisos privados"
chmod 711 $APP/storage $APP/storage/app
mkdir -p $APP/storage/app/private $APP/storage/logs
chown $U:$U $APP/storage/app/private $APP/storage/logs
chmod 700 $APP/storage/app/private $APP/storage/logs $APP/storage/framework $APP/bootstrap/cache

echo "== 4. Sistema: librerias, panel y tablas (tarda unos minutos)"
como "composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress --quiet"
grep -q '^APP_KEY=base64:' $APP/.env || como "php artisan key:generate --force"
como "bash scripts/deploy.sh --force"

echo "== 5. Super Administrador"
ADMINS="$(mysql -NBe "SELECT COUNT(*) FROM $DB.users WHERE role='super_admin'")"
if [[ "$ADMINS" == 0 ]]; then
  while true; do
    read -rsp "Clave nueva para $EMAIL (12 o mas caracteres, no se ve): " P </dev/tty; echo
    read -rsp "Repite la clave: " P2 </dev/tty; echo
    [[ ${#P} -ge 12 ]] || { echo "Muy corta."; continue; }
    [[ "$P" == "$P2" ]] || { echo "No coinciden."; continue; }
    break
  done
  como "php artisan config:clear" >/dev/null
  export SEED_SUPERADMIN_EMAIL="$EMAIL" SEED_SUPERADMIN_PASSWORD="$P"
  sudo --preserve-env=SEED_SUPERADMIN_EMAIL,SEED_SUPERADMIN_PASSWORD -u $U -H bash -c "cd $APP && php artisan db:seed --force" | grep -v 'SEED_' || true
  unset SEED_SUPERADMIN_EMAIL SEED_SUPERADMIN_PASSWORD P P2
  como "php artisan config:cache" >/dev/null
  # La clave la eligio su dueno aqui mismo: no hace falta cambiarla al entrar
  mysql -e "UPDATE $DB.users SET must_change_password=0 WHERE role='super_admin'"
fi

echo "== 6. Tareas automaticas y despliegue desde GitHub"
bash $APP/scripts/server-setup.sh
systemctl reload php8.2-fpm

echo "== 7. Suspension del hosting (se prueba y se reactiva)"
install -m 755 $APP/scripts/hosting-suspension.sh /usr/local/sbin/hosting-suspension-kikiriki
ver() { curl -s -o /dev/null -m 20 -w '%{http_code}' "$1" || true; }
hosting-suspension-kikiriki suspender; sleep 3
echo "suspendido -> $(ver https://$DOM/login) (debe ser 503); group-cyp.com -> $(ver https://group-cyp.com) (debe ser 302)"
hosting-suspension-kikiriki reactivar; sleep 3
hosting-suspension-kikiriki estado

echo "== 8. Comprobacion"
echo "Instalacion limpia: empresas=$(mysql -NBe "SELECT COUNT(*) FROM $DB.tenants") usuarios=$(mysql -NBe "SELECT COUNT(*) FROM $DB.users") superadmin=$(mysql -NBe "SELECT COUNT(*) FROM $DB.users WHERE role='super_admin'")"
echo "salud -> $(ver https://$DOM/up)  login -> $(ver https://$DOM/login)  api -> $(ver https://$DOM/api/v1/app/config)  instalador -> $(ver https://$DOM/install)"
for d in chatpro.pe group-cyp.com farmaciadermofarm.com tantapanaderia.com; do echo "$d -> $(ver https://$d)"; done
crontab -u $U -l
como "php artisan app:check-production" || true
echo "== FIN =="
