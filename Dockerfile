FROM composer:2
RUN docker-php-ext-install pdo_mysql && apk add --no-cache ffmpeg
WORKDIR /srv
ENTRYPOINT []
CMD ["php","artisan","serve","--host=0.0.0.0","--port=8000","--no-reload"]
