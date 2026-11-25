<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\ConfigurationUrlParser;
use PDO;

#[Signature('db:ensure')]
#[Description('Create the configured database when it does not exist')]
class EnsureDatabaseExists extends Command
{
    public function handle(): int
    {
        $connectionName = (string) config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if (! is_array($connection)) {
            $this->error("Database connection [{$connectionName}] is not configured.");

            return self::FAILURE;
        }

        if (! empty($connection['url'])) {
            $connection = (new ConfigurationUrlParser)->parseConfiguration($connection);
        }

        $driver = $connection['driver'] ?? null;

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->error('Automatic database creation is supported only for MySQL and MariaDB.');

            return self::FAILURE;
        }

        $database = (string) ($connection['database'] ?? '');

        if ($database === '') {
            $this->error('The configured database name is empty.');

            return self::FAILURE;
        }

        $socket = (string) ($connection['unix_socket'] ?? '');
        $charset = (string) ($connection['charset'] ?? 'utf8mb4');
        $dsn = $socket !== ''
            ? "mysql:unix_socket={$socket};charset={$charset}"
            : sprintf(
                'mysql:host=%s;port=%s;charset=%s',
                (string) ($connection['host'] ?? '127.0.0.1'),
                (string) ($connection['port'] ?? 3306),
                $charset,
            );
        $options = $connection['options'] ?? [];

        if (! is_array($options)) {
            $this->error('The configured database connection options are invalid.');

            return self::FAILURE;
        }

        $pdo = new PDO(
            $dsn,
            (string) ($connection['username'] ?? ''),
            (string) ($connection['password'] ?? ''),
            array_replace($options, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]),
        );
        $quotedDatabase = '`'.str_replace('`', '``', $database).'`';
        $pdo->exec("CREATE DATABASE IF NOT EXISTS {$quotedDatabase}");

        $this->info("Database [{$database}] is ready.");

        return self::SUCCESS;
    }
}
