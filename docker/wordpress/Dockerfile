FROM wordpress:7.2.0-php8.3-apache

USER root

RUN apt-get update \
    && apt-get upgrade -y \
    && rm -rf /var/lib/apt/lists/*
