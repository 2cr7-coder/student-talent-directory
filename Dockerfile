FROM php:8.2-apache

# The base image has no MySQL driver, and the app talks to MySQL through PDO.
RUN docker-php-ext-install pdo_mysql
