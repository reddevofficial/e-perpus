<?php

namespace Tests\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Builds the real ICT Project student schema shape inside the disposable
 * `absensi_test` database. The live `absensi` database is never touched.
 */
final class IctAttendanceSchema
{
    /**
     * Points `config('absensi.*')` at the disposable ICT schema. `.env.testing`
     * still carries the legacy flat `students`/`classes` shape, so every test
     * that reads attendance data must state the real shape explicitly.
     */
    public static function configure(): void
    {
        config([
            'absensi.connection' => 'absensi',
            'absensi.table' => 'murid',
            'absensi.primary_key' => 'id',
            'absensi.columns' => [
                'uuid' => 'uuid',
                'name' => 'nama',
                'student_number' => 'nisn',
                'nipd' => 'nipd',
                'birth_date' => 'tanggal_lahir',
                'photo' => 'image_path',
                'class' => null,
                'is_active' => 'status',
            ],
            'absensi.active_value' => 'aktif',
            'absensi.soft_delete_column' => 'deleted_at',
            'absensi.cache_ttl' => 0,
            'absensi.class_join' => [
                'table' => null,
                'foreign_key' => 'class_id',
                'owner_key' => 'id',
                'name_column' => 'name',
                'joins' => [
                    ['table' => 'rombel', 'first' => 'murid.rombel_id', 'second' => 'rombel.id'],
                    ['table' => 'tingkat', 'first' => 'rombel.tingkat_id', 'second' => 'tingkat.id'],
                    ['table' => 'jurusan', 'first' => 'rombel.jurusan_id', 'second' => 'jurusan.id'],
                    ['table' => 'indeks', 'first' => 'rombel.indeks_id', 'second' => 'indeks.id'],
                ],
                'name_expression' => "CONCAT_WS(' ', tingkat.nama, jurusan.nama, indeks.nama)",
            ],
        ]);

        Cache::flush();
    }

    public const ACTIVE_UUID = '4f1b7a10-1111-4a1b-8c1a-000000000101';

    public const DELETED_UUID = '4f1b7a10-1111-4a1b-8c1a-000000000102';

    public const INACTIVE_UUID = '4f1b7a10-1111-4a1b-8c1a-000000000103';

    public static function create(): void
    {
        $schema = Schema::connection('absensi');

        foreach (['murid', 'rombel', 'tingkat', 'jurusan', 'indeks'] as $table) {
            $schema->dropIfExists($table);
        }

        $schema->create('tingkat', function ($table) {
            $table->id();
            $table->string('nama');
        });

        $schema->create('jurusan', function ($table) {
            $table->id();
            $table->string('nama');
            $table->softDeletes();
        });

        $schema->create('indeks', function ($table) {
            $table->id();
            $table->string('nama');
        });

        $schema->create('rombel', function ($table) {
            $table->id();
            $table->unsignedBigInteger('tingkat_id')->nullable();
            $table->unsignedBigInteger('jurusan_id')->nullable();
            $table->unsignedBigInteger('indeks_id')->nullable();
            $table->softDeletes();
        });

        $schema->create('murid', function ($table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nama');
            $table->string('nipd')->unique();
            $table->string('nisn')->unique();
            $table->string('tempat_lahir')->default('Bandung');
            $table->string('image_path')->nullable();
            $table->date('tanggal_lahir');
            $table->unsignedBigInteger('rombel_id')->nullable();
            $table->string('status')->default('aktif');
            $table->softDeletes();
            $table->timestamps();
        });

        $connection = $schema->getConnection();

        $tingkat = $connection->table('tingkat')->insertGetId(['nama' => 'XI']);
        $jurusan = $connection->table('jurusan')->insertGetId(['nama' => 'TKI']);
        $indeks = $connection->table('indeks')->insertGetId(['nama' => '1']);

        $rombel = $connection->table('rombel')->insertGetId([
            'tingkat_id' => $tingkat,
            'jurusan_id' => $jurusan,
            'indeks_id' => $indeks,
        ]);

        $connection->table('murid')->insert([
            [
                'uuid' => self::ACTIVE_UUID,
                'nama' => 'Ayu Lestari',
                'nipd' => '0051234501',
                'nisn' => '0051234561',
                'tanggal_lahir' => '2010-03-15',
                'rombel_id' => $rombel,
                'status' => 'aktif',
                'deleted_at' => null,
            ],
            [
                'uuid' => self::DELETED_UUID,
                'nama' => 'Budi Arsip',
                'nipd' => '0051234502',
                'nisn' => '0051234562',
                'tanggal_lahir' => '2010-04-20',
                'rombel_id' => $rombel,
                'status' => 'aktif',
                'deleted_at' => now(),
            ],
            [
                'uuid' => self::INACTIVE_UUID,
                'nama' => 'Citra Lulus',
                'nipd' => '0051234503',
                'nisn' => '0051234563',
                'tanggal_lahir' => '2009-06-02',
                'rombel_id' => $rombel,
                'status' => 'lulus',
                'deleted_at' => null,
            ],
        ]);
    }

    /**
     * Adds another class (tingkat/jurusan/indeks + rombel) and one student in it.
     *
     * @return string the new student's UUID
     */
    public static function addStudentInClass(
        string $uuid,
        string $name,
        string $studentNumber,
        string $tingkat,
        string $jurusan,
        string $indeks,
        string $status = 'aktif',
        string $birthDate = '2010-01-01',
    ): string {
        $connection = Schema::connection('absensi')->getConnection();

        $tingkatId = $connection->table('tingkat')->insertGetId(['nama' => $tingkat]);
        $jurusanId = $connection->table('jurusan')->insertGetId(['nama' => $jurusan]);
        $indeksId = $connection->table('indeks')->insertGetId(['nama' => $indeks]);

        $rombelId = $connection->table('rombel')->insertGetId([
            'tingkat_id' => $tingkatId,
            'jurusan_id' => $jurusanId,
            'indeks_id' => $indeksId,
        ]);

        $connection->table('murid')->insert([
            'uuid' => $uuid,
            'nama' => $name,
            'nipd' => 'NIPD-'.substr($uuid, -4),
            'nisn' => $studentNumber,
            'tanggal_lahir' => $birthDate,
            'rombel_id' => $rombelId,
            'status' => $status,
            'deleted_at' => null,
        ]);

        return $uuid;
    }
}
