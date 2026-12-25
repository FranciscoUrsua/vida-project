<?php

namespace App\Services\Instantaneas;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/** Opera el volcado y la restauración transaccional del destino PostgreSQL. */
final class VolcadoPostgres
{
    private const VACIAR_PUBLIC = <<<'SQL'
        DO $$
        DECLARE
            r record;
        BEGIN
            FOR r IN SELECT extname FROM pg_extension
                     WHERE extowner = current_user::regrole AND extnamespace = 'public'::regnamespace LOOP
                EXECUTE format('DROP EXTENSION IF EXISTS %I CASCADE', r.extname);
            END LOOP;
            FOR r IN SELECT c.relname, c.relkind FROM pg_class c
                     WHERE c.relnamespace = 'public'::regnamespace AND c.relowner = current_user::regrole
                       AND c.relkind IN ('r', 'p', 'v', 'm', 'S', 'f') LOOP
                EXECUTE format('DROP %s IF EXISTS public.%I CASCADE', CASE r.relkind
                    WHEN 'v' THEN 'VIEW' WHEN 'm' THEN 'MATERIALIZED VIEW' WHEN 'S' THEN 'SEQUENCE'
                    WHEN 'f' THEN 'FOREIGN TABLE' ELSE 'TABLE' END, r.relname);
            END LOOP;
            FOR r IN SELECT p.oid::regprocedure AS firma FROM pg_proc p
                     WHERE p.pronamespace = 'public'::regnamespace AND p.proowner = current_user::regrole
                       AND NOT EXISTS (SELECT 1 FROM pg_depend d WHERE d.objid = p.oid AND d.deptype = 'e') LOOP
                EXECUTE format('DROP ROUTINE IF EXISTS %s CASCADE', r.firma);
            END LOOP;
            FOR r IN SELECT t.typname FROM pg_type t
                     WHERE t.typnamespace = 'public'::regnamespace AND t.typowner = current_user::regrole
                       AND t.typtype IN ('e', 'd', 'r', 'm') LOOP
                EXECUTE format('DROP TYPE IF EXISTS public.%I CASCADE', r.typname);
            END LOOP;
        END
        $$;

        SQL;

    public function volcarBase(string $fichero): void
    {
        $conexion = $this->conexion();
        $resultado = Process::timeout(1800)->env($this->entornoPostgres())->run([
            $this->binario('pg_dump'), '-Fc', '--no-owner', '--no-privileges',
            '-h', (string) $conexion['host'], '-p', (string) $conexion['port'], '-U', (string) $conexion['username'],
            '-f', $fichero, (string) $conexion['database'],
        ]);
        if ($resultado->failed()) {
            throw new InstantaneaException('pg_dump ha fallado: '.trim($resultado->errorOutput()));
        }
    }

    public function prepararSql(string $carpetaPunto, string $control, string $volcado): string
    {
        File::ensureDirectoryExists($control, 0700);
        $sql = $control.'/volcado-'.Str::uuid().'.sql';
        try {
            $resultado = Process::timeout(1800)->run([
                $this->binario('pg_restore'), '--no-owner', '--no-privileges', '-f', $sql, $carpetaPunto.'/'.$volcado,
            ]);
            if ($resultado->failed() || ! chmod($sql, 0600)) {
                throw new InstantaneaException('No se pudo preparar íntegramente el volcado.');
            }
        } catch (\Throwable $e) {
            File::delete($sql);

            throw $e;
        }

        return $sql;
    }

    public function restaurarBase(string $sql, string $control): void
    {
        $conexion = $this->conexion();
        $vaciar = $control.'/vaciando-'.Str::uuid().'.sql';
        try {
            File::put($vaciar, self::VACIAR_PUBLIC);
            $carga = Process::timeout(1800)->env($this->entornoPostgres())->run([
                $this->binario('psql'), '--no-psqlrc', '--quiet', '--single-transaction', '-v', 'ON_ERROR_STOP=1',
                '-h', (string) $conexion['host'], '-p', (string) $conexion['port'], '-U', (string) $conexion['username'],
                '-d', (string) $conexion['database'], '-f', $vaciar, '-f', $sql,
            ]);
            if ($carga->failed()) {
                throw new InstantaneaException('La carga transaccional del volcado ha fallado.');
            }
        } finally {
            File::delete($vaciar);
        }
        DB::purge();
        DB::reconnect();
    }

    public function cortarConexiones(Connection $exclusion): void
    {
        $pid = $exclusion->selectOne('SELECT pg_backend_pid() AS pid', [], false)->pid;
        $conexiones = DB::select("SELECT pid, usename, state FROM pg_stat_activity WHERE datname=current_database() AND backend_type='client backend' AND pid NOT IN (pg_backend_pid(), ?)", [$pid]);
        foreach ($conexiones as $conexion) {
            if ($conexion->state !== 'idle' || $conexion->usename !== $this->conexion()['username']) {
                throw new InstantaneaException('Hay conexiones activas o ajenas al destino certificado; no se puede restaurar.');
            }
        }
        foreach ($conexiones as $conexion) {
            if (! DB::selectOne('SELECT pg_terminate_backend(?) AS terminada', [$conexion->pid])->terminada) {
                throw new InstantaneaException('No se pudo cerrar una conexión inactiva del destino.');
            }
        }
    }

    public function nombreBase(): string
    {
        return (string) $this->conexion()['database'];
    }

    /** @return array<string, mixed> */
    private function conexion(): array
    {
        /** @var array<string, mixed> $conexion */
        $conexion = DB::connection()->getConfig();
        if (($conexion['driver'] ?? null) !== 'pgsql') {
            throw new InstantaneaException('Las instantáneas solo funcionan con PostgreSQL.');
        }
        $real = DB::connection()->selectOne('SELECT current_database() AS base, host(inet_server_addr()) AS servidor, inet_server_port() AS puerto, current_user AS usuario', [], false);
        if ($real->base !== $conexion['database'] || $real->usuario !== $conexion['username'] || $real->servidor === null || $real->puerto === null) {
            throw new InstantaneaException('No se puede identificar de forma inequívoca la conexión PostgreSQL del volcado.');
        }
        $conexion['host'] = $real->servidor;
        $conexion['port'] = $real->puerto;

        return $conexion;
    }

    /** @return array<string, string> */
    private function entornoPostgres(): array
    {
        return ['PGPASSWORD' => (string) ($this->conexion()['password'] ?? '')];
    }

    private function binario(string $nombre): string
    {
        return (string) config("vida.instantaneas.binarios.{$nombre}", $nombre);
    }
}
