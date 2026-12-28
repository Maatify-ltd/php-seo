#!/usr/bin/env bash

# Runs every test that needs no service. tests/Integration needs a database; composer test:integration runs it.

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/../.."
find tests -type f -name '*Test.php' ! -path 'tests/Integration/*' -print0 \
  | sort -z \
  | xargs -0 -n1 php
