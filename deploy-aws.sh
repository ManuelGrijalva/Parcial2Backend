#!/bin/bash

# [AWS] Script de despliegue para EC2
# Ejecutar este script en el servidor AWS EC2

echo "=== Iniciando despliegue de Laravel MultiTenant en AWS EC2 ==="

# Actualizar sistema
sudo apt update && sudo apt upgrade -y

# Instalar dependencias necesarias
sudo apt install -y nginx mysql-server php8.2 php8.2-fpm php8.2-mysql php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip php8.2-bcmath unzip

# Instalar Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Configurar directorio del proyecto
PROJECT_DIR="/var/www/laravel-multitenant"
sudo mkdir -p $PROJECT_DIR
sudo chown -R www-data:www-data $PROJECT_DIR
sudo chmod -R 755 $PROJECT_DIR

# Clonar repositorio (ajustar URL)
cd /var/www/
sudo git clone https://github.com/ManuelGrijalva/Parcial2Backend.git laravel-multitenant
cd $PROJECT_DIR

# Cambiar a rama de producción
sudo git checkout feature/segundoParcial

# Instalar dependencias PHP
sudo -u www-data composer install --no-dev --optimize-autoloader

# Configurar permisos de Laravel
sudo chown -R www-data:www-data $PROJECT_DIR
sudo chmod -R 755 $PROJECT_DIR
sudo chmod -R 775 $PROJECT_DIR/storage
sudo chmod -R 775 $PROJECT_DIR/bootstrap/cache

# Copiar archivo de configuración de producción
sudo cp .env.production .env
sudo chown www-data:www-data .env

# Generar clave de aplicación
sudo -u www-data php artisan key:generate

# Crear base de datos principal
sudo mysql -e "CREATE DATABASE IF NOT EXISTS laravel_production;"
sudo mysql -e "CREATE USER IF NOT EXISTS 'laravel_user'@'localhost' IDENTIFIED BY 'secure_password_change_this';"
sudo mysql -e "GRANT ALL PRIVILEGES ON *.* TO 'laravel_user'@'localhost';"
sudo mysql -e "FLUSH PRIVILEGES;"

# Ejecutar migraciones
sudo -u www-data php artisan migrate --force

# Optimizar aplicación para producción
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache

# Configurar Nginx
sudo tee /etc/nginx/sites-available/laravel-multitenant > /dev/null <<EOF
server {
    listen 80;
    server_name 18.188.115.104 *.18.188.115.104;
    root $PROJECT_DIR/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    # [TENANT] Capturar subdominios para multitenancy
    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

# Habilitar sitio
sudo ln -sf /etc/nginx/sites-available/laravel-multitenant /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default

# Reiniciar servicios
sudo systemctl restart nginx
sudo systemctl restart php8.2-fpm

echo "=== Despliegue completado ==="
echo "URL: http://18.188.115.104"
echo "Para crear tenants: php artisan tenant:migrate {nombre_tenant}"