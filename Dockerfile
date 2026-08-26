FROM webdevops/php-apache:8.3

RUN mkdir -p /share && chown application:application /share && chmod 0775 /share
