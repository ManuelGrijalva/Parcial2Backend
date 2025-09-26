#!/bin/bash

# [FIX] Script para verificar y corregir permisos de Laravel

echo "=== Verificando y corrigiendo permisos de Laravel ==="

# Obtener directorio actual
CURRENT_DIR=$(pwd)

# Verificar si estamos en directorio de Laravel
if [ ! -f "artisan" ]; then
    echo "Error: No se encontró el archivo artisan. Ejecute este script desde el directorio raíz de Laravel."
    exit 1
fi

echo "Directorio de Laravel detectado: $CURRENT_DIR"

# Crear directorios necesarios si no existen
echo "Creando directorios necesarios..."
mkdir -p storage/framework/cache/data
mkdir -p storage/framework/sessions
mkdir -p storage/framework/testing
mkdir -p storage/framework/views
mkdir -p storage/logs
mkdir -p storage/app/public
mkdir -p bootstrap/cache

# Configurar permisos correctos
echo "Configurando permisos..."

# Permisos generales del proyecto
sudo chown -R www-data:www-data $CURRENT_DIR
sudo chmod -R 755 $CURRENT_DIR

# Permisos específicos para storage
sudo chmod -R 775 storage/
sudo chmod -R 775 bootstrap/cache/

# Permisos para archivos específicos
sudo chmod 644 .env 2>/dev/null || echo "Archivo .env no encontrado"
sudo chmod 644 .env.production 2>/dev/null || echo "Archivo .env.production no encontrado"

# Verificar permisos
echo "Verificando permisos..."
echo "Permisos de storage/:"
ls -la storage/

echo "Permisos de bootstrap/cache/:"
ls -la bootstrap/cache/

# Limpiar cachés
echo "Limpiando cachés..."
php artisan cache:clear 2>/dev/null || echo "No se pudo limpiar cache"
php artisan config:clear 2>/dev/null || echo "No se pudo limpiar config"
php artisan route:clear 2>/dev/null || echo "No se pudo limpiar routes"
php artisan view:clear 2>/dev/null || echo "No se pudo limpiar views"

echo "=== Corrección de permisos completada ==="