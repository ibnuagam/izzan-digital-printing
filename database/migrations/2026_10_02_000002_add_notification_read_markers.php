<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_messages', function (Blueprint $t) {
            $t->timestamp('read_at')->nullable();
            $t->index(['sender_role', 'read_at']);
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->timestamp('admin_seen_at')->nullable();
            $t->timestamp('customer_seen_at')->nullable();
            $t->index(['status', 'admin_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::table('order_messages', function (Blueprint $t) {
            $t->dropIndex(['sender_role', 'read_at']);
            $t->dropColumn('read_at');
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->dropIndex(['status', 'admin_seen_at']);
            $t->dropColumn(['admin_seen_at', 'customer_seen_at']);
        });
    }
};
