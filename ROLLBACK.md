# Restore the pre-Shop site

Run this in a root shell inside Container 104 (Apache2). The archive contains the web root and Apache site configuration from before the Shop changes. The commands preserve the current copies of both directories under dated names.

```sh
(
  set -eu
  backup=/root/hmax-backup-2026-11-30.tar.gz
  test -s "$backup"
  stage=$(mktemp -d)
  stamp=$(date +%Y%m%d-%H%M%S)
  tar -xzf "$backup" -C "$stage" var/www/html etc/apache2/sites-available
  test -f "$stage/var/www/html/index.php"
  test -d "$stage/etc/apache2/sites-available"
  cd /
  mv /var/www/html "/var/www/html-before-restore-$stamp"
  mv "$stage/var/www/html" /var/www/html
  mv /etc/apache2/sites-available "/etc/apache2/sites-available-before-restore-$stamp"
  mv "$stage/etc/apache2/sites-available" /etc/apache2/sites-available
  git -C /var/www/html switch main
  apachectl configtest
  systemctl reload apache2
)
```

The Git tag for the original site is `pre-shop-2026-11-30`.
