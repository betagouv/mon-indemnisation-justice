# CleverCloud attend un Dockerfile dans le repo via `CC_DOCKERFILE` et `CC_APP_FOLDER`, c'est pourquoi ce fichier est aussi
# simple (https://www.clever.cloud/developers/doc/deploy/applications/docker/)
FROM rabbitmq:4.1-management

USER root
RUN apt-get update \
 && apt-get install -y --no-install-recommends jq \
 && rm -rf /var/lib/apt/lists/*

COPY conf/rabbitmq.conf /etc/rabbitmq/conf.d/20-definitions.conf
RUN echo '{}' > /etc/rabbitmq/definitions.json \
 && chown rabbitmq:rabbitmq /etc/rabbitmq/definitions.json /etc/rabbitmq/conf.d/20-definitions.conf

COPY entrypoint.sh /usr/local/bin/cc-entrypoint.sh
RUN chmod 755 /usr/local/bin/cc-entrypoint.sh

USER rabbitmq

EXPOSE 15672 5672
ENTRYPOINT ["cc-entrypoint.sh"]

