#!/usr/bin/env bash
set -euo pipefail

web_pid=''
scheduler_pid=''

stop_processes() {
    local pid
    for pid in "$scheduler_pid" "$web_pid"; do
        if [[ -n "$pid" ]]; then
            kill -TERM -- "-$pid" 2>/dev/null || true
        fi
    done
    wait || true
}

trap stop_processes EXIT
trap 'exit 143' TERM
trap 'exit 130' INT

# Keep Railpack's startup and wait for its migrations and cache setup to finish.
setsid "$@" &
web_pid=$!
until curl --noproxy '*' --fail --silent --max-time 2 --output /dev/null "http://127.0.0.1:${PORT:-80}/up"; do
    if ! kill -0 "$web_pid" 2>/dev/null || (( SECONDS >= 180 )); then
        echo 'Lendly web startup failed: /up did not become ready.' >&2
        exit 1
    fi
    sleep 1
done

echo 'Starting the Lendly scheduler.'
setsid php artisan schedule:work --no-interaction &
scheduler_pid=$!

# Give Railway a failure to restart if either required process exits.
status=0
wait -n "$web_pid" "$scheduler_pid" || status=$?
echo 'A required Lendly process stopped.' >&2
if (( status == 0 )); then
    status=1
fi
exit "$status"
