#!/bin/bash
# Serve the local PrestaShop install in ps/ on http://localhost:8084.
set -e

cd "$(dirname "$0")"
platform_dir=../../local-platforms

# PrestaShop 9.2 supports PHP 8.1 to 8.5, so use Homebrew's php@8.5 (keg-only, installed next to
# the default php). Set PHP to use another binary.
php_bin=${PHP:-/opt/homebrew/opt/php@8.5/bin/php}
if [ ! -x "$php_bin" ]; then
    printf '%s\n' "PHP not found at $php_bin. Install it with: brew install php@8.5" >&2
    exit 1
fi

if ! nc -z 127.0.0.1 3307 2>/dev/null; then
    "$platform_dir/start.sh"
    if ! nc -z 127.0.0.1 3307 2>/dev/null; then
        printf '%s\n' 'MySQL did not start on 127.0.0.1:3307.' >&2
        exit 1
    fi
fi

log_file=.dev-server.log
: > "$log_file"
printf 'KS Origin: http://localhost:8084\n'
printf 'PHP error log: %s/%s\n' "$PWD" "$log_file"

# PHP's built-in server has no URL rewriting, so the shop's friendly URLs are turned off.
# Deprecation notices are hidden: PrestaShop's bundled modules raise many on PHP 8.5.
# The awk filter drops the server's request lines; with workers each line starts with "[pid] ".
exec env PHP_CLI_SERVER_WORKERS=4 "$php_bin" -d cli_server.color=0 -d memory_limit=512M -d max_execution_time=120 \
    -d upload_max_filesize=64M -d post_max_size=64M -d 'error_reporting=E_ALL & ~E_DEPRECATED' \
    -S 0.0.0.0:8084 -t ps 2> >(
    awk -v log_file="$log_file" '
        /^(\[[0-9]+\] )?\[[^]]+\] [0-9.]+:[0-9]+ (Accepted|Closing|Closed without sending a request)/ { next }
        /^(\[[0-9]+\] )?\[[^]]+\] [0-9.]+:[0-9]+ \[[23][0-9][0-9]\]: / { next }
        {
            print >> log_file
            fflush(log_file)
            print
            fflush()
        }
    ' >&2
)
