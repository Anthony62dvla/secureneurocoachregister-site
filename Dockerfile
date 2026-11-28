# secureneurocoachregister.org - WordPress + Neurocoach Register plugin (LaneAI Deploy, KVM 2)
# Official WordPress image. Pin the version; update deliberately by changing this line.
FROM wordpress:6.8-php8.3-apache

# Apache: real visitor IP from the Coolify proxy (the plugin rate-limits applications per IP),
# hide version, security headers
RUN a2enmod remoteip headers
COPY docker/apache-remoteip.conf /etc/apache2/conf-available/zz-remoteip.conf
COPY docker/apache-security.conf /etc/apache2/conf-available/zz-laneai-security.conf
RUN a2enconf zz-remoteip zz-laneai-security
COPY docker/php-overrides.ini /usr/local/etc/php/conf.d/zz-laneai.ini

# Code is baked into the image (immutable): plugin + must-use plugins.
# The official entrypoint copies /usr/src/wordpress into /var/www/html on each fresh container.
COPY wp-content/plugins/neurocoach-register /usr/src/wordpress/wp-content/plugins/neurocoach-register
COPY wp-content/mu-plugins /usr/src/wordpress/wp-content/mu-plugins
RUN chown -R root:root /usr/src/wordpress/wp-content/plugins/neurocoach-register /usr/src/wordpress/wp-content/mu-plugins \
 && mkdir -p /var/www/html/wp-content/uploads /var/lib/ncr-private \
 && chown www-data:www-data /var/www/html/wp-content/uploads /var/lib/ncr-private \
 && chmod 750 /var/lib/ncr-private

HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
  CMD curl -fsS -o /dev/null http://127.0.0.1/wp-includes/images/blank.gif || exit 1
