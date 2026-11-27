# Production image for Render, Railway, Fly.io, or any Docker host.
FROM php:8.3-apache

RUN a2enmod rewrite headers expires \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && { echo 'upload_max_filesize=20M'; echo 'post_max_size=64M'; echo 'max_file_uploads=50'; echo 'memory_limit=256M'; echo 'expose_php=Off'; } > /usr/local/etc/php/conf.d/portfolio.ini

COPY . /var/www/html/
COPY docker-entrypoint.sh /usr/local/bin/portfolio-entrypoint
RUN chmod +x /usr/local/bin/portfolio-entrypoint \
 && chown -R www-data:www-data /var/www/html/data /var/www/html/uploads

EXPOSE 80
ENTRYPOINT ["portfolio-entrypoint"]
CMD ["apache2-foreground"]
