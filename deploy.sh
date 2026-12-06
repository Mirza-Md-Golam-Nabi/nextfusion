#!/bin/bash
set -euo pipefail

PHP="/opt/cpanel/ea-php83/root/usr/bin/php"
BRANCH="dev"
FIRST_DEPLOY=false

echo "🚀 Deployment started..."

# Pull the latest code from Git
git pull origin "$BRANCH"
echo "✅ Git pull done"

# Download composer.phar if it isn't here yet
if [ ! -f composer.phar ]; then
    curl -fsSL https://getcomposer.org/installer | "$PHP"
    echo "✅ Composer downloaded"
fi

# Run composer install before artisan down - if the new code doesn't
# match the old vendor/ folder, artisan down itself will crash, and
# the next deploy attempt will get stuck at this same spot (deadlock).
# It also republishes Filament's CSS/JS (post-autoload-dump runs
# filament:upgrade), which are not in Git.
"$PHP" composer.phar install --no-dev --optimize-autoloader
echo "✅ Composer done"

# public/build is not in Git, so the React/Vite frontend has to be built
# here. Packages are installed now, while the site is still up; the build
# itself runs after artisan down because Vite empties public/build first.
# Without Node.js, run `npm run build` locally and upload public/build.
HAS_NPM=false
if command -v npm >/dev/null 2>&1; then
    HAS_NPM=true
    npm ci
    echo "✅ npm packages installed"
elif [ ! -f public/build/manifest.json ]; then
    echo "❌ npm not found and public/build is missing."
    echo "   Run 'npm run build' locally and upload the public/build folder."
    exit 1
else
    echo "⚠️  npm not found - using the public/build already on the server."
    echo "   If the frontend changed, run 'npm run build' locally and upload public/build."
fi

# Write KEY="value" into .env (replaces the existing line, or appends it)
set_env() {
    local key="$1"
    local value="$2"
    value="${value//\\/\\\\}"
    value="${value//\"/\\\"}"
    local line="${key}=\"${value}\""

    if grep -q "^${key}=" .env; then
        local escaped="${line//\\/\\\\}"
        escaped="${escaped//&/\\&}"
        escaped="${escaped//|/\\|}"
        sed -i "s|^${key}=.*|${escaped}|" .env
    else
        echo "$line" >> .env
    fi
}

# Create .env on the first deploy and fill in the database settings.
# If the script stops halfway (empty input, Ctrl+C, no terminal), the
# trap deletes the half-made .env so the next run asks again instead of
# skipping this block with a broken .env.
if [ ! -f .env ]; then
    trap 'rm -f .env' EXIT
    cp .env.example .env

    DEFAULT_APP_URL="https://$(basename "$PWD")"
    DEFAULT_DB_USERNAME="nextfusi_mirza"
    read -r -p "APP_URL [$DEFAULT_APP_URL]: " APP_URL
    APP_URL="${APP_URL:-$DEFAULT_APP_URL}"
    read -r -p "DB_DATABASE: " DB_DATABASE
    read -r -p "DB_USERNAME [$DEFAULT_DB_USERNAME]: " DB_USERNAME
    DB_USERNAME="${DB_USERNAME:-$DEFAULT_DB_USERNAME}"
    read -r -p "DB_PASSWORD: " DB_PASSWORD
    echo

    if [ -z "$DB_DATABASE" ]; then
        echo "❌ DB_DATABASE is required"
        exit 1
    fi

    set_env APP_NAME "NextFusion"
    set_env APP_ENV "production"
    set_env APP_DEBUG "false"
    # Schools put this URL in their own .env as CENTRAL_URL, and uploaded
    # image links are built from it - it must be the real domain.
    set_env APP_URL "$APP_URL"
    set_env DB_CONNECTION "mysql"
    set_env DB_HOST "localhost"
    set_env DB_PORT "3306"
    set_env DB_DATABASE "$DB_DATABASE"
    set_env DB_USERNAME "$DB_USERNAME"
    set_env DB_PASSWORD "$DB_PASSWORD"

    "$PHP" artisan key:generate --force
    trap - EXIT
    FIRST_DEPLOY=true
    echo "✅ .env created"
fi

# Send every request to public/ when the domain points at the project root
if [ ! -f .htaccess ]; then
    cat > .htaccess <<'EOF'
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteRule ^(.*)$ public/$1 [L,QSA]
</IfModule>
EOF
    echo "✅ .htaccess created"
fi

# Link public/storage so uploaded files (photos, logos) can be served
if [ ! -L public/storage ]; then
    "$PHP" artisan storage:link
    echo "✅ Storage linked"
fi

"$PHP" artisan down
echo "✅ Maintenance mode ON"

if [ "$HAS_NPM" = true ]; then
    npm run build
    echo "✅ Frontend built"
fi

# Migrate
"$PHP" artisan migrate --force
echo "✅ Migration done"

# First deploy: admin user, products and website content. Only once -
# running it again would overwrite products and posts edited in the
# admin panel. --force is required in production, otherwise the
# confirmation prompt fails and stops the deploy in maintenance mode.
if [ "$FIRST_DEPLOY" = true ]; then
    "$PHP" artisan db:seed --force
    echo "✅ Database seeded"
else
    # Add new SMS response codes (updates existing ones in place)
    "$PHP" artisan db:seed --class=SmsResponseCodeSeeder --force
    echo "✅ SMS response codes synced"
fi

# Cache clear
"$PHP" artisan optimize:clear
"$PHP" artisan filament:optimize-clear
echo "✅ Cache cleared"

# Cache rebuild
"$PHP" artisan optimize
"$PHP" artisan filament:optimize
echo "✅ Cache rebuilt"

# Force the queue worker to load the new code
"$PHP" artisan queue:restart
echo "✅ Queue restarted"

"$PHP" artisan up
echo "✅ Maintenance mode OFF"

if [ "$FIRST_DEPLOY" = true ]; then
    echo "⚠️  Log in to /admin as admin@nextfusion.com (password: password) and change the password now."
    echo "⚠️  Fill in the MAIL_* settings in .env if the site needs to send email."
fi

echo "🎉 Deployment finished!"
