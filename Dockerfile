# Demo image: Ubuntu 24.04 + PHP 8.3 + Apache.
# The SQLite database is created and seeded when the container starts.
FROM ubuntu:24.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        apache2 libapache2-mod-php8.3 php8.3-cli php8.3-intl php8.3-mbstring \
        php8.3-sqlite3 php8.3-xml php8.3-zip unzip ca-certificates \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
RUN rm -f index.html

# Install dependencies first so this layer is cached between code changes.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && cp config/app_local.example.php config/app_local.php \
    && mkdir -p tmp logs \
    && chown -R www-data:www-data tmp logs \
    && chmod +x docker/start.sh

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN echo 'Listen ${PORT}' > /etc/apache2/ports.conf \
    && echo 'ServerName localhost' > /etc/apache2/conf-enabled/servername.conf

# Render sets PORT itself; 8080 is the default for running the image locally.
ENV PORT=8080 \
    DEBUG=false \
    DATABASE_URL=sqlite:////var/www/html/tmp/demo.sqlite

EXPOSE 8080
CMD ["docker/start.sh"]
