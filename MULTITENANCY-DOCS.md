# Documentación de Multitenancy - Laravel

## ¿Qué es Multitenancy?

**Multitenancy** es un modelo de arquitectura en el que una misma aplicación puede servir a múltiples clientes (tenants), manteniendo aislados sus datos. En este proyecto, cada subdominio apunta a un esquema de base de datos diferente.

## Implementación en este proyecto

### 1. Middleware de Multitenancy
- **Archivo**: `app/Http/Middleware/MultiTenancyMiddleware.php`
- **Función**: Detecta el subdominio y configura automáticamente la conexión a la BD del tenant
- **Ejemplos de subdominios**:
  - `empresa1.midominio.com` → Base de datos: `tenant_empresa1`
  - `empresa2.midominio.com` → Base de datos: `tenant_empresa2`

### 2. Configuración de Base de Datos
- Cada tenant tiene su propia base de datos con prefijo `tenant_`
- La conexión se configura dinámicamente en tiempo de ejecución
- Aislamiento completo de datos entre tenants

### 3. Comandos Artisan para Tenants

#### Crear/Migrar un tenant:
```bash
php artisan tenant:migrate empresa1
```

#### Crear tenant con seeders:
```bash
php artisan tenant:migrate empresa1 --seed
```

### 4. Estructura de URLs

#### Desarrollo local:
- `empresa1.localhost` → Tenant empresa1
- `empresa2.localhost` → Tenant empresa2

#### Producción:
- `empresa1.midominio.com` → Tenant empresa1
- `empresa2.midominio.com` → Tenant empresa2

### 5. Seguridad
- Validación de nombres de tenant (solo alfanuméricos y guiones bajos)
- Sanitización automática de entrada
- Aislamiento completo de datos por tenant
- Los usuarios de un tenant NO pueden acceder a datos de otro tenant

### 6. Configuración AWS
- IP pública: **18.188.115.104**
- CORS configurado para múltiples orígenes
- Script de despliegue automatizado incluido

## Archivos modificados/creados:

### Nuevos archivos:
- `app/Http/Middleware/MultiTenancyMiddleware.php` - Middleware principal
- `app/Console/Commands/TenantMigrate.php` - Comando para migraciones
- `app/Providers/TenantServiceProvider.php` - Provider de servicios
- `.env.production` - Configuración para AWS
- `deploy-aws.sh` - Script de despliegue
- `fix-permissions.sh` - Script de corrección de permisos

### Archivos modificados:
- `app/Http/Kernel.php` - Registro de middleware
- `app/Models/Usuario.php` - Soporte para multitenancy
- `app/Models/Tarea.php` - Soporte para multitenancy
- `config/cors.php` - Configuración para AWS

## Uso en desarrollo:

1. **Configurar hosts locales**:
   ```
   # Agregar a /etc/hosts (Linux/Mac) o C:\Windows\System32\drivers\etc\hosts (Windows)
   127.0.0.1 empresa1.localhost
   127.0.0.1 empresa2.localhost
   ```

2. **Crear tenants**:
   ```bash
   php artisan tenant:migrate empresa1
   php artisan tenant:migrate empresa2
   ```

3. **Acceder**:
   - http://empresa1.localhost:8000
   - http://empresa2.localhost:8000

## Uso en producción (AWS):

1. **Configurar DNS**:
   - Apuntar subdominios a IP 18.188.115.104

2. **Ejecutar script de despliegue**:
   ```bash
   chmod +x deploy-aws.sh
   ./deploy-aws.sh
   ```

3. **Crear tenants en producción**:
   ```bash
   php artisan tenant:migrate empresa1
   ```