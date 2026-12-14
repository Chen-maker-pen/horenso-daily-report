#!/bin/sh
# Container entrypoint: prepare the demo database, then start Apache.
set -e
cd /var/www/html

# Render provides the public URL; HostHeaderMiddleware needs it when debug is off.
export APP_FULL_BASE_URL="${APP_FULL_BASE_URL:-${RENDER_EXTERNAL_URL:-http://localhost:${PORT}}}"

if [ -z "$SECURITY_SALT" ]; then
    echo "SECURITY_SALT is not set" >&2
    exit 1
fi

# The free plan has no persistent disk, so every start begins with fresh demo data.
FIRST_START=0
[ -f tmp/demo.sqlite ] || FIRST_START=1

bin/cake migrations migrate --no-lock
if [ "$FIRST_START" = "1" ]; then
    bin/cake seeds run --yes
fi

chown -R www-data:www-data tmp logs
exec apache2ctl -D FOREGROUND
