#!/usr/bin/env bash

# Runs a command with a new MySQL server in Docker, and removes the server after it, also when the command fails.
# Usage: with-mysql.sh COMMAND [ARGUMENT...]

set -euo pipefail

if [[ "$#" -eq 0 ]]; then
  echo 'Usage: with-mysql.sh COMMAND [ARGUMENT...]' >&2
  exit 1
fi
if ! docker compose version >/dev/null 2>&1; then
  echo 'The integration checks require Docker with Compose.' >&2
  exit 1
fi
if ! docker info >/dev/null 2>&1; then
  echo 'The integration checks require a running Docker server.' >&2
  exit 1
fi
if ! php -r 'exit(in_array("mysql", class_exists("PDO") ? PDO::getAvailableDrivers() : [], true) ? 0 : 1);'; then
  echo 'The integration checks require the PHP extension pdo_mysql.' >&2
  exit 1
fi

directory="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# Each run has its own name and password, so two runs do not meet.
project="maatify-seo-test-$(php -r 'echo bin2hex(random_bytes(6));')"
MAATIFY_SEO_TEST_DB_PASSWORD="$(php -r 'echo bin2hex(random_bytes(16));')"
export MAATIFY_SEO_TEST_DB_PASSWORD
compose=(docker compose --project-name "$project" --file "${directory}/compose.yml")

cleanup() {
  status=$?
  trap - EXIT
  # A second Ctrl-C stops the Docker command that runs, but not this function.
  trap ':' INT TERM HUP
  if [[ "$status" -ne 0 ]]; then
    "${compose[@]}" logs --no-color --tail 50 2>&1 | grep -v 'GENERATED ROOT PASSWORD' >&2 || echo 'The log of the server is not available.' >&2
  fi
  for attempt in 1 2 3; do
    if "${compose[@]}" down --volumes --remove-orphans --timeout 5; then
      break
    fi
    if [[ "$attempt" -eq 3 ]]; then
      printf 'The Docker project [%s] was not removed.\n' "$project" >&2
      exit 1
    fi
  done
  label="label=com.docker.compose.project=${project}"
  left="$(docker ps --all --quiet --filter "$label" && docker volume ls --quiet --filter "$label" && docker network ls --quiet --filter "$label")"
  if [[ -n "$left" ]]; then
    printf 'The Docker project [%s] left a container, a volume, or a network.\n' "$project" >&2
    exit 1
  fi
  exit "$status"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

"${compose[@]}" up --detach --wait --wait-timeout 180
address="$("${compose[@]}" port mysql 3306)"
export MAATIFY_SEO_TEST_DB_DSN="mysql:host=127.0.0.1;port=${address##*:};dbname=maatify_seo_test;charset=utf8mb4"
export MAATIFY_SEO_TEST_DB_USER='maatify_seo'

"$@"
