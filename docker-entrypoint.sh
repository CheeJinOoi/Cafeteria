#!/bin/sh
set -e

if [ -n "$PORT" ]; then
  echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf
  echo "Listen $PORT" > /etc/apache2/ports.conf
fi

exec "$@"
