<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lets an admin suspend an account (checked at login).
        if (!Schema::hasColumn('users', 'is_blocked')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_blocked')->default(false)->after('is_verified');
            });
        }

        // The phone number the customer typed at checkout, so the shop can reach them.
        if (!Schema::hasColumn('bookings', 'contact_phone')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('contact_phone', 30)->nullable()->after('rider_details');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_blocked')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_blocked');
            });
        }

        if (Schema::hasColumn('bookings', 'contact_phone')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropColumn('contact_phone');
            });
        }
    }
};
