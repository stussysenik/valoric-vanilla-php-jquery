FROM php:8.4-cli-alpine

# Install SQLite extension and required tools
RUN apk add --no-cache \
    sqlite \
    sqlite-dev \
    nodejs \
    npm \
    git \
    unzip \
    curl

# Install PHP SQLite extension
RUN docker-php-ext-install pdo_sqlite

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
HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD curl -f http://localhost:8080/ || exit 1

# Start the PHP built-in server
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/router.php"]
