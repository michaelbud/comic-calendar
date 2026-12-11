#!/usr/bin/env bash
set -euo pipefail

cc_root="$RUNNER_TEMP/comic-calendar"
cc_pid_file="$cc_root/server.pid"
cc_address="127.0.0.1:3021"

if [[ -f "$cc_pid_file" ]]; then
    cc_pid="$(cat "$cc_pid_file")"
    kill -TERM -- "-$cc_pid" 2>/dev/null || true
    for attempt in {1..15}; do
        if ! curl --max-time 1 --silent "http://$cc_address/" -o /dev/null; then
            break
        fi
        sleep 1
    done
fi

PHP_CLI_SERVER_WORKERS=6 setsid php -d realpath_cache_size=0 -d opcache.enable=0 \
    -S "$cc_address" -t "$cc_root/wordpress" "$GITHUB_WORKSPACE/tests/router.php" \
    >> "$cc_root/server.log" 2>&1 </dev/null &
printf '%s\n' "$!" > "$cc_pid_file"

for attempt in {1..15}; do
    if curl --fail --silent "http://$cc_address/comic-library/" -o /dev/null; then
        exit 0
    fi
    sleep 1
done

tail -30 "$cc_root/server.log" >&2
exit 1
