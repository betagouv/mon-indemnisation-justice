FROM dunglas/frankenphp:1.14-php8.6.1-trixie AS frankenphp

# Extra .bashrc config
RUN echo "alias ll='ls -l'" > /root/.bashrc
RUN echo "alias la='ls -la'" >> /root/.bashrc
RUN echo "PS1='\[\033[01;33m\]\h \[\033[01;34m\]\w $\[\033[00m\] '" >> /root/.bashrc
RUN echo "export LANG='fr_FR.UTF8'" >> /root/.bashrc
RUN echo "export LC_CTYPE=fr_FR.UTF-8" >> /root/.bashrc
RUN echo "export LC_ALL=fr_FR.UTF-8" >> /root/.bashrc

# Generic utils
RUN apt-get update -y && \
    apt-get upgrade -y --fix-missing && \
    apt-get install -y vim wget locales && \
    # Librairies requises pour que Firefox (installé par puppeteer) fonctionne \
    apt-get install -y libgtk-3-0 libasound2 libx11-xcb1 && \
    # Librairies pour vérifier via `xmllint` la présence de scripts dans les fichiers SVG \
    apt-get install -y libxml2-utils && \
    rm -rf /var/lib/apt/lists/*

# Configurer la langue Française 🇫🇷
RUN sed -i '/fr_FR.UTF-8/s/^#//g' /etc/locale.gen
RUN locale-gen fr_FR.UTF-8

# PHP extensions
RUN install-php-extensions \
    @composer \
    zip \
    intl \
    calendar \
    pdo pdo_pgsql pgsql \
    bcmath \
    gd

# Extension amqp : PECL n'est plus fourni à partir de PHP 8.6, on passe par PIE
COPY --from=ghcr.io/php/pie:bin /pie /usr/bin/pie
RUN apt-get update && apt-get install -y librabbitmq-dev unzip \
    && pie install php-amqp/php-amqp \
    && rm -rf /var/lib/apt/lists/*

# PHP config : la même que sur CleverCloud. FrankenPHP charge aussi `/app/php.ini` (répertoire courant), mais la CLI
# (bin/console, phpunit, composer) ne lit que `$PHP_INI_DIR/php.ini`.
COPY backend/php.ini $PHP_INI_DIR/php.ini

# Node
RUN curl -fsSL https://deb.nodesource.com/setup_24.x | bash -
RUN apt-get install -y nodejs
# Contournement de l'erreur https://github.com/nodejs/node/issues/62425#issuecomment-4200715930
RUN npm install -g npm@11
RUN npm install --force -g yarn

# Installer pdf2text pour pouvoir extraire le texte d'un fichier PDF
RUN apt install -y poppler-utils

# Installer un client Postgre
RUN apt install -y postgresql-client
RUN echo 'alias database="psql \${DATABASE_URL/\?*/}"' >> /root/.bashrc

# Cleanups
RUN apt autoremove -y

ENV TZ=Europe/Paris
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app

FROM frankenphp AS dev

ENV APP_ENV=dev

# Hors de /app pour ne pas être masqué par le volume `./backend:/app` en dev
COPY .docker/php/demarrage.sh /usr/local/bin/demarrage.sh

RUN chmod +x /usr/local/bin/demarrage.sh

ENTRYPOINT ["/usr/local/bin/demarrage.sh"]

CMD ["frankenphp", "php-server", "-r", "/app/public", "-a", "/app/public/index.php"]

FROM dev AS test

ENV APP_ENV=test

COPY backend /app

RUN --mount=type=cache,target=/root/.cache/composer COMPOSER_CACHE_DIR=/root/.cache/composer composer install --no-ansi ${COMPOSER_OPTS} --no-progress --optimize-autoloader
# Installer les dépendances javascript (puppeteer & firefox pour l'impression PDF)
RUN yarn install && npx puppeteer browsers install firefox

COPY frontend/package.json frontend/yarn.lock /app/assets/

WORKDIR /app/assets

RUN --mount=type=cache,target=/root/.yarn YARN_CACHE_FOLDER=/root/.yarn yarn install --prod --frozen-lockfile

COPY frontend /app/assets

RUN --mount=type=cache,target=/root/.vite VITE_CACHE_DIR=/root/.vite yarn build --outDir=/app/public/build --base=/build

RUN rm -Rf /app/assets

CMD ["frankenphp", "run", "--config", "/app/Caddyfile"]

WORKDIR /app

