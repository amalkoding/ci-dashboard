<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTemuansTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 5,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'auditor_id' => [
                'type' => 'INT',
                'constraint' => 5,
                'unsigned' => true,
            ],
            'judul' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'jumlah_keg' => [
                'type' => 'INT',
                'constraint' => 11,
                'default' => 0,
            ],
            'nominal' => [
                'type' => 'DECIMAL',
                'constraint' => '15,2',
                'null' => true,
            ],
            'rekomendasi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'isi_temuan_spi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'jangka_waktu' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'jenis_temuan' => [
                'type' => 'ENUM',
                'constraint' => ['administrasi', 'keuangan'],
                'default' => 'administrasi',
            ],
            'unit_kerja_terkait_id' => [
                'type' => 'INT',
                'constraint' => 5,
                'unsigned' => true,
                'null' => true,
            ],
            'bidang_spi_id' => [
                'type' => 'INT',
                'constraint' => 5,
                'unsigned' => true,
                'null' => true,
            ],
            'tanggapan_auditee_update' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'tanggal_tindak_lanjut' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'dokumen_pendukung' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
            'status_spi' => [
                'type' => 'ENUM',
                'constraint' => [
                    'SESUAI REKOMENDASI',
                    'DALAM PROSES TINDAK LANJUT',
                    'BELUM DI TINDAKLANJUTI',
                    'TIDAK DAPAT DI TINDAK LANJUT'
                ],
                'default' => 'BELUM DI TINDAKLANJUTI',
            ],
            'verifikator' => [
                'type' => 'BOOLEAN',
                'default' => false,
            ],
            'auditor_spi_id' => [
                'type' => 'INT',
                'constraint' => 5,
                'unsigned' => true,
                'null' => true,
            ],
            'komentar_spi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('auditor_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('unit_kerja_terkait_id', 'units', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('bidang_spi_id', 'bidangs', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('auditor_spi_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('temuans');
    }

    public function down()
    {
        $this->forge->dropTable('temuans');
    }
}
