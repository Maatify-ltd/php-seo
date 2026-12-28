#!/usr/bin/env bash

# Checks the syntax of every PHP file of the package, and of the tools.

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/../.."
{ find src tests examples consumer-harness scripts -type f -name '*.php' -print0; printf '%s\0' .php-cs-fixer.php; } \
  | sort -z \
  | xargs -0 -n1 php -l
