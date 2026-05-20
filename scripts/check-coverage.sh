#!/usr/bin/env sh
set -eu

ROOT="$(CDPATH= cd -- "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

MIN_COVERAGE="${MIN_COVERAGE:-100}"

echo "==> Running test suite with code coverage (minimum ${MIN_COVERAGE}%)..."
echo

if command -v docker >/dev/null 2>&1 && [ -f docker-compose.yml ]; then
  docker compose run --rm --no-TTY test composer test:coverage
else
  composer test:coverage
fi

read_coverage() {
  php -r '
    $xml = simplexml_load_file("coverage.xml");
    if ($xml === false) {
        fwrite(STDERR, "Could not read coverage.xml\n");
        exit(1);
    }
    $metrics = $xml->project->metrics;
    $covered = (float) $metrics["coveredstatements"];
    $total = (float) $metrics["statements"];
    if ($total === 0.0) {
        echo "0";
        exit(0);
    }
    echo round(($covered / $total) * 100, 2);
  '
}

if command -v php >/dev/null 2>&1; then
  LINE_COVERAGE="$(read_coverage)"
elif command -v docker >/dev/null 2>&1 && [ -f docker-compose.yml ]; then
  LINE_COVERAGE="$(docker compose run --rm --no-TTY test php -r '
    $xml = simplexml_load_file("coverage.xml");
    $metrics = $xml->project->metrics;
    $covered = (float) $metrics["coveredstatements"];
    $total = (float) $metrics["statements"];
    echo $total === 0.0 ? "0" : round(($covered / $total) * 100, 2);
  ')"
else
  echo "ERROR: Need php or docker to read coverage.xml"
  exit 1
fi

echo
echo "==> Line coverage: ${LINE_COVERAGE}% (required: ${MIN_COVERAGE}%)"

if [ "$(printf '%s\n' "$LINE_COVERAGE" "$MIN_COVERAGE" | sort -n | head -1)" != "$MIN_COVERAGE" ]; then
  echo "FAIL: Coverage ${LINE_COVERAGE}% is below ${MIN_COVERAGE}%"
  exit 1
fi

echo "PASS: Coverage meets the required threshold."
echo
echo "==> Coverage artifacts:"
echo "  - HTML report: coverage/index.html"
echo "  - Clover XML:  coverage.xml"
echo
echo "Open the HTML report:"
echo "  open coverage/index.html"
