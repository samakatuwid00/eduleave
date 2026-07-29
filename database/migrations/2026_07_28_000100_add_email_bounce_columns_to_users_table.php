<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Set when a delivery-status report reports a permanent (5.x.x)
            // failure for this address. Nulled if the user corrects it.
            $table->timestamp('email_bounced_at')->nullable()->index();
            $table->string('email_bounce_code', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['email_bounced_at']);
            $table->dropColumn(['email_bounced_at', 'email_bounce_code']);
        });
    }
};
