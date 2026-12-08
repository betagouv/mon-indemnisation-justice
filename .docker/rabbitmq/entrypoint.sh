#!/bin/bash
# Écrit le contenu de $RABBITMQ_DEFINITIONS (JSON) dans definitions.json,
# puis lance RabbitMQ, qui le charge au démarrage.
set -eu


if [ -n "${RABBITMQ_DEFINITIONS:-}" ]; then
  # Validation du JSON
  if ! printf '%s' "$RABBITMQ_DEFINITIONS" | jq empty; then
    echo "RABBITMQ_DEFINITIONS n'est pas un JSON valide" >&2
    exit 1
  fi
  printf '%s' "$RABBITMQ_DEFINITIONS" > /etc/rabbitmq/definitions.json
  echo "Définitions chargées depuis RABBITMQ_DEFINITIONS"
else
  echo "RABBITMQ_DEFINITIONS absente : démarrage sans topologie"
fi

exec docker-entrypoint.sh rabbitmq-server