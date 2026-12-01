#!/usr/bin/env bash
set -euo pipefail

psql \
  --username "$POSTGRES_USER" \
  --dbname "$POSTGRES_DB" \
  --set=application_database="$DB_DATABASE" \
  --set=application_user="$DB_USERNAME" \
  --set=application_password="$DB_PASSWORD" \
  --set=provisioner_user="$DB_PROVISIONER_USERNAME" \
  --set=provisioner_password="$DB_PROVISIONER_PASSWORD" \
  --set=ON_ERROR_STOP=1 <<'SQL'
SELECT format('CREATE ROLE %I LOGIN PASSWORD %L', :'application_user', :'application_password') \gexec
SELECT format('CREATE ROLE %I LOGIN CREATEROLE CREATEDB PASSWORD %L', :'provisioner_user', :'provisioner_password') \gexec
SELECT format('CREATE DATABASE %I OWNER %I', :'application_database', :'application_user') \gexec
SQL
