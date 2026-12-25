<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Categories are created by admin *users* (users.is_admin), but created_by
 * pointed at the unused admins table, so creating a category failed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable()->change();
        });

        // Old rows point at admins ids, which don't match users.
        \Illuminate\Support\Facades\DB::table('categories')
            ->whereNotIn('created_by', \Illuminate\Support\Facades\DB::table('users')->select('id'))
            ->update(['created_by' => null]);

        Schema::table('categories', function (Blueprint $table) {
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
        });
    }
};
