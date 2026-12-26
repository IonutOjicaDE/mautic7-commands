#!/bin/bash
set -euo pipefail

[[ $# == 1 ]] || exit 64
case "$1" in
  list) command_args=(list) ;;
  clear-cache) command_args=(cache:clear) ;;
  segments) command_args=(mautic:segments:update --batch-limit=1000) ;;
  campaigns-rebuild) command_args=(mautic:campaigns:rebuild --batch-limit=1000) ;;
  campaigns-trigger) command_args=(mautic:campaigns:trigger --batch-limit=1000) ;;
  broadcasts) command_args=(mautic:broadcasts:send --limit=350) ;;
  messages) command_args=(mautic:messages:send) ;;
  reports) command_args=(mautic:reports:scheduler) ;;
  webhooks) command_args=(mautic:webhooks:process) ;;
  plugins) command_args=(mautic:plugins:reload) ;;
  imports) command_args=(mautic:import --limit=300) ;;
  cleanup-preview) command_args=(mautic:maintenance:cleanup --days-old=180 --dry-run) ;;
  iplookup) command_args=(mautic:iplookup:download) ;;
  migrations) command_args=(doctrine:migrations:status) ;;
  schema) command_args=(doctrine:schema:validate) ;;
  *) printf 'Unknown operation.\n' >&2; exit 64 ;;
esac

umask 027
cd /var/www/mautic
exec 9</var/lib/mautic-locks/jobs.lock
if ! flock --nonblock 9; then
  printf 'A Mautic job is already running. Try again after it completes.\n' >&2
  exit 75
fi
if [[ -f /run/mautic-backup/active ]]; then
  printf 'Mautic is in backup maintenance.\n' >&2
  exit 75
fi

SECONDS=0
rc=0
timeout --kill-after=5s 55s /usr/bin/php8.5 -d memory_limit=512M bin/console \
  "${command_args[@]}" --env=prod --no-debug --no-interaction || rc=$?
printf '\nElapsed: %s seconds. Exit code: %s.\n' "$SECONDS" "$rc"
exit "$rc"
