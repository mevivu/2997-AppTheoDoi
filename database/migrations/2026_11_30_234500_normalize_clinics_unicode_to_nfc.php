<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('clinics') || !class_exists(\Normalizer::class)) {
            return;
        }

        DB::table('clinics')
            ->select(['id', 'name', 'address'])
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $updates = [];

                    if (is_string($row->name) && $row->name !== '') {
                        $nfcName = \Normalizer::normalize($row->name, \Normalizer::FORM_C);
                        if (is_string($nfcName) && $nfcName !== $row->name) {
                            $updates['name'] = $nfcName;
                        }
                    }

                    if (is_string($row->address) && $row->address !== '') {
                        $nfcAddress = \Normalizer::normalize($row->address, \Normalizer::FORM_C);
                        if (is_string($nfcAddress) && $nfcAddress !== $row->address) {
                            $updates['address'] = $nfcAddress;
                        }
                    }

                    if (!empty($updates)) {
                        DB::table('clinics')
                            ->where('id', $row->id)
                            ->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        // Chuẩn hóa Unicode NFD -> NFC là chuyển đổi chuẩn dữ liệu không mất mát, không cần rollback.
    }
};
