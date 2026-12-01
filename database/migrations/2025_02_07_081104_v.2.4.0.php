<?php

use App\Models\Item;
use App\Support\DbCompat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DbCompat::isPgsql()) {
            // MySQL blanks the removed 'rejected' value on MODIFY and the chunks below repair it; pgsql must map it first
            DbCompat::pgsqlDropEnumCheck('items', 'status');
            DB::table('items')->whereIn('status', ['rejected', ''])->update(['status' => 'permanent rejected']);
            DbCompat::pgsqlSetEnumValues('items', 'status', ['review', 'approved', 'soft rejected', 'permanent rejected', 'sold out', 'featured', 'resubmitted']);
        } else {
            DB::statement("ALTER TABLE items MODIFY COLUMN status ENUM(
                'review',
                'approved',
                'soft rejected',
                'permanent rejected',
                'sold out',
                'featured',
                'resubmitted'
            ) NOT NULL");

            Item::chunk(100, static function ($items) {
                $tempUsers = [];
                foreach ($items as $item) {
                    if (!empty($item->rejected_reason) && empty($item->status)) {
                        $tempUsers[] = [
                            'id' => $item->id,
                            'status' => 'permanent rejected',
                        ];
                    }
                }
                if (!empty($tempUsers)) {
                    DbCompat::updateById(Item::class, $tempUsers, ['status']);
                }
            });
            Item::chunk(100, static function ($items) {
                $tempUsers = [];
                foreach ($items as $item) {
                    if (empty($item->status)) {
                        $tempUsers[] = [
                            'id' => $item->id,
                            'status' => 'permanent rejected',
                        ];
                    }
                }
                if (!empty($tempUsers)) {
                    DbCompat::updateById(Item::class, $tempUsers, ['status']);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DbCompat::isPgsql()) {
            DbCompat::pgsqlDropEnumCheck('items', 'status');
            DB::table('items')->where('status', 'permanent rejected')->update(['status' => 'rejected']);
            DbCompat::pgsqlSetEnumValues('items', 'status', ['review', 'approved', 'rejected', 'sold out', 'featured']);
            return;
        }

        DB::statement("ALTER TABLE items MODIFY COLUMN status ENUM(
            'review',
            'approved',
            'rejected',
            'sold out',
            'featured'
        ) NOT NULL");

        DB::table('items')
        ->where('status', 'permanent rejected')
        ->update(['status' => 'rejected']);
    }
};
