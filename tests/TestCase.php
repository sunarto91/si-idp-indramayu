<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Membuat aplikasi testing dan memastikan database
     * pengujian tidak menggunakan database utama.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $config = $app->make('config');

        if (
            ! $app->environment('testing') ||
            $config->get('database.default') !== 'sqlite' ||
            $config->get('database.connections.sqlite.driver') !== 'sqlite' ||
            $config->get('database.connections.sqlite.database') !== ':memory:'
        ) {
            throw new RuntimeException(
                'Pengujian dihentikan: konfigurasi database testing tidak aman. '
                .'Pengujian wajib menggunakan SQLite in-memory.'
            );
        }

        $connection = $app->make('db')->connection();

        if (
            $connection->getDriverName() !== 'sqlite' ||
            $connection->getDatabaseName() !== ':memory:'
        ) {
            throw new RuntimeException(
                'Pengujian dihentikan: koneksi database efektif tidak aman. '
                .'Koneksi wajib menggunakan SQLite in-memory.'
            );
        }

        return $app;
    }
}
