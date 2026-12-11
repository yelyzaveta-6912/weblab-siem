FROM debian:13-slim
RUN apt-get update && apt-get install -y --no-install-recommends apache2 libapache2-mod-php php-cli libapache2-mod-security2 modsecurity-crs curl ca-certificates && rm -rf /var/lib/apt/lists/* \
 && a2enmod security2 rewrite unique_id \
 && cp /etc/modsecurity/modsecurity.conf-recommended /etc/modsecurity/modsecurity.conf \
 && sed -i 's/^SecRuleEngine DetectionOnly/SecRuleEngine On/' /etc/modsecurity/modsecurity.conf \
 && sed -i 's|^SecAuditLog .*|SecAuditLog /var/log/weblab/modsec_audit.log|' /etc/modsecurity/modsecurity.conf \
 && sed -i 's/^SecAuditLogParts .*/SecAuditLogParts AHZ/' /etc/modsecurity/modsecurity.conf \
 && mkdir -p /var/log/weblab \
 && rm -f /var/www/html/index.html
RUN sed -i 's|^ErrorLog .*|ErrorLog /var/log/weblab/error.log|' /etc/apache2/apache2.conf
COPY lab.conf /etc/apache2/sites-available/000-default.conf
COPY index.php /var/www/html/index.php
COPY entrypoint.sh /usr/local/bin/lab-entrypoint
RUN chmod +x /usr/local/bin/lab-entrypoint && apache2ctl configtest
EXPOSE 80
ENTRYPOINT ["/usr/local/bin/lab-entrypoint"]
