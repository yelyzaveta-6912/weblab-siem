#!/bin/sh
set -eu
mkdir -p /var/log/weblab
for f in access.log error.log modsec_audit.log security.json; do touch "/var/log/weblab/$f"; done
chown www-data:www-data /var/log/weblab/security.json
chmod 640 /var/log/weblab/security.json
exec apache2ctl -D FOREGROUND
