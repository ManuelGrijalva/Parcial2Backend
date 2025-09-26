<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class TenantMigrate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:migrate {tenant} {--seed : Ejecutar seeders después de las migraciones}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '[TENANT] Ejecuta migraciones para un tenant específico';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tenant = $this->argument('tenant');
        $shouldSeed = $this->option('seed');
        
        // Validar nombre del tenant
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tenant)) {
            $this->error('Nombre de tenant inválido. Solo se permiten letras, números y guiones bajos.');
            return 1;
        }
        
        $this->info("Configurando migraciones para tenant: {$tenant}");
        
        // Configurar conexión de base de datos para el tenant
        $databaseName = 'tenant_' . $tenant;
        
        Config::set('database.connections.tenant', [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => $databaseName,
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ]);
        
        try {
            // Crear base de datos si no existe
            $this->createDatabaseIfNotExists($databaseName);
            
            // Ejecutar migraciones en la conexión del tenant
            $this->info("Ejecutando migraciones para {$tenant}...");
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--force' => true
            ]);
            
            $this->info("Migraciones completadas para {$tenant}");
            
            // Ejecutar seeders si se especificó
            if ($shouldSeed) {
                $this->info("Ejecutando seeders para {$tenant}...");
                Artisan::call('db:seed', [
                    '--database' => 'tenant',
                    '--force' => true
                ]);
                $this->info("Seeders completados para {$tenant}");
            }
            
        } catch (\Exception $e) {
            $this->error("Error al migrar tenant {$tenant}: " . $e->getMessage());
            return 1;
        }
        
        $this->info("Proceso completado exitosamente para tenant: {$tenant}");
        return 0;
    }
    
    /**
     * Crea la base de datos del tenant si no existe
     */
    private function createDatabaseIfNotExists($databaseName)
    {
        $this->info("Verificando si existe la base de datos: {$databaseName}");
        
        // Conectar sin especificar base de datos
        $connection = new \PDO(
            "mysql:host=" . env('DB_HOST', '127.0.0.1') . ";port=" . env('DB_PORT', '3306'),
            env('DB_USERNAME', 'forge'),
            env('DB_PASSWORD', ''),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        
        // Crear base de datos si no existe
        $sql = "CREATE DATABASE IF NOT EXISTS `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
        $connection->exec($sql);
        
        $this->info("Base de datos {$databaseName} verificada/creada");
    }
}
