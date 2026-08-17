FROM php:8.4-fpm-alpine

# Install nginx, SQLite, Node.js, and required tools
RUN apk add --no-cache \
    nginx \
    sqlite \
    sqlite-dev \
    nodejs \
    npm \
    git \
    unzip \
    curl \
    supervisor

# Install PHP SQLite extension
RUN docker-php-ext-install pdo_sqlite

# Configure nginx
RUN mkdir -p /run/nginx /app/data /var/log/supervisor
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/valoric.ini
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Set working directory
WORKDIR /app

# Copy composer files first (for layer caching)
COPY composer.json composer.lock ./
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
RUN composer install --no-dev --optimize-autoloader --no-scripts

# Copy application code
COPY . .

# Install Node dependencies and build CSS
RUN npm ci && npm run build:css

# Ensure data directory exists and is writable
RUN mkdir -p /app/data && chmod 777 /app/data

# Expose port
EXPOSE 8080

# Health check
HEALTHCHECK --interval=30s --timeout=3s --start-period=10s --retries=3 \
    CMD curl -f http://localhost:8080/ || exit 1

# Start supervisord (manages nginx + php-fpm)
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
