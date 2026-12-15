#!/usr/bin/env sh
set -eu

root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cd "$root"
if [ "$#" -gt 2 ]; then
    printf 'Usage : %s [projet Compose] [port local]\n' "$0" >&2
    exit 2
fi
project=${1:-}
if [ "$#" -eq 2 ]; then
    case "$2" in ''|*[!0-9]*) printf 'Port invalide.\n' >&2; exit 2 ;; esac
    if [ "$2" -lt 1 ] || [ "$2" -gt 65535 ]; then
        printf 'Port invalide.\n' >&2
        exit 2
    fi
    export APP_PORT="$2"
fi
if [ -z "$project" ]; then
    config=$(docker compose config)
    project=$(printf '%s\n' "$config" | awk '$1 == "name:" {print $2; exit}')
    unset config
fi
case "$project" in
    ''|[!a-z0-9]*|*[!a-z0-9_-]*) printf 'Nom de projet Compose invalide.\n' >&2; exit 2 ;;
esac
printf 'Saisis %s pour confirmer la suppression des volumes de ce projet Compose : ' "$project"
IFS= read -r confirm || exit 1
if [ "$confirm" != "$project" ]; then
    printf 'Réinitialisation annulée.\n'
    exit 1
fi

docker compose -p "$project" down --volumes
docker compose -p "$project" up --build --pull never -d --wait
binding=$(docker compose -p "$project" port app 80)
case "$binding" in
    127.0.0.1:*) ;;
    *) printf 'Liaison HTTP locale inattendue.\n' >&2; exit 1 ;;
esac

attempt=0
while [ "$attempt" -lt 30 ]; do
    if curl --noproxy '*' -fsS --max-time 2 "http://$binding/" >/dev/null 2>&1; then
        printf 'Projet %s prêt sur http://%s/\n' "$project" "$binding"
        exit 0
    fi
    attempt=$((attempt + 1))
    sleep 1
done
printf 'Le service HTTP ne répond pas.\n' >&2
exit 1
