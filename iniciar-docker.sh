#!/bin/bash
set -e

# Asegurar que exista el archivo .env en la maquina anfitriona
if [ ! -f .env ]; then
    echo "Creando archivo .env local a partir de .env.example..."
    cp .env.example .env
fi

echo "Iniciando contenedores con Docker Compose..."
docker compose up -d --build

echo "Esperando que la base de datos este lista..."
sleep 4

echo "Ejecutando migraciones..."
docker compose exec app php artisan migrate --force

echo "Cargando datos base y usuario de prueba..."
docker compose exec app php artisan db:seed --force

echo "Cargando catalogo de Ubigeo..."
docker compose exec app php artisan db:seed --class=UbigeoSeeder --force

echo ""
echo "=========================================================="
echo "ECORUTAS iniciado con exito en Docker!"
echo "URL de acceso: http://localhost:8000"
echo "Usuario: test@example.com"
echo "Password: password"
echo "=========================================================="
