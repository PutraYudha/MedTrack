#!/bin/sh
set -eu

MYSQL_APP_USER_VALUE=${MYSQL_APP_USER:-}
MYSQL_APP_PASSWORD_VALUE=${MYSQL_APP_PASSWORD:-}

case "$MYSQL_APP_USER_VALUE" in
    ''|*[!A-Za-z0-9_]*)
        echo "MYSQL_APP_USER must contain only letters, digits, and underscores." >&2
        exit 1
        ;;
esac

if [ "${#MYSQL_APP_PASSWORD_VALUE}" -ne 64 ]; then
    echo "MYSQL_APP_PASSWORD must be a 64-character hexadecimal value." >&2
    exit 1
fi
case "$MYSQL_APP_PASSWORD_VALUE" in
    *[!A-Fa-f0-9]*)
        echo "MYSQL_APP_PASSWORD must be a 64-character hexadecimal value." >&2
        exit 1
        ;;
esac

mysql --protocol=socket --user=root --password="$MYSQL_ROOT_PASSWORD" <<SQL
CREATE USER IF NOT EXISTS '$MYSQL_APP_USER_VALUE'@'%' IDENTIFIED BY '$MYSQL_APP_PASSWORD_VALUE';
GRANT SELECT, INSERT, UPDATE, DELETE ON medtrack.* TO '$MYSQL_APP_USER_VALUE'@'%';
SQL
