#!/bin/sh
set -eu
if [ "$#" -gt 0 ]; then exec "$@"; fi
rm -f /run/moodle-ready
# Expose the local public port internally too, so Moodle can test its own router.
publicport="${HTTP_PORT:-8088}"
case "$publicport" in ''|*[!0-9]*) echo 'Invalid HTTP_PORT' >&2; exit 1;; esac
if [ "$publicport" -lt 1 ] || [ "$publicport" -gt 65535 ]; then exit 1; fi
if [ "$publicport" != 80 ]; then
    printf 'Listen %s\n' "$publicport" > /etc/apache2/conf-enabled/public-port.conf
    sed -i "s/<VirtualHost .*>/<VirtualHost *:80 *:$publicport>/" /etc/apache2/sites-available/000-default.conf
fi
sslport="${HTTPS_PORT:-8443}"
case "$sslport" in ''|*[!0-9]*) echo 'Invalid HTTPS_PORT' >&2; exit 1;; esac
if [ "$sslport" -lt 1024 ] || [ "$sslport" -gt 65535 ]; then exit 1; fi
test -s /run/moodle-tls/localhost.crt && test -s /run/moodle-tls/localhost.key
cp /run/moodle-tls/localhost.crt /usr/local/share/ca-certificates/moodle-security-localhost.crt
update-ca-certificates > /dev/null
printf 'Listen %s https\n' "$sslport" > /etc/apache2/conf-enabled/moodle-ssl-port.conf
sed -i "s/<VirtualHost .*>/<VirtualHost *:$sslport>/" /etc/apache2/sites-available/moodle-ssl.conf
a2ensite moodle-ssl > /dev/null
mkdir -p /var/www/moodledata
chown www-data:www-data /var/www/moodledata
# Cron shares configuration and data, but never executes installation/upgrade.
if php -r '
 $db = new PDO("pgsql:host=" . getenv("MOODLE_DB_HOST") . ";dbname=" . getenv("MOODLE_DB_NAME"), getenv("MOODLE_DB_USER"), getenv("MOODLE_DB_PASSWORD"));
 $query = $db->prepare("SELECT count(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?");
 $query->execute(["public", "mdl_config"]);
 exit($query->fetchColumn() ? 0 : 1);
'; then
    runuser -u www-data -- php /var/www/html/admin/cli/upgrade.php --non-interactive
else
    runuser -u www-data -- php /opt/moodle/install-moodle.php
fi
runuser -u www-data -- php /opt/moodle/configure.php
touch /run/moodle-ready
exec apache2ctl -D FOREGROUND
