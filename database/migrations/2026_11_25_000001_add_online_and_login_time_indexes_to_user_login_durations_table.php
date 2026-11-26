<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index the open-session lookup and the login time on user login durations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('user_login_durations', function (Blueprint $table) {
            $table->index(
                ['logged_out_at', 'duration_in_seconds', 'last_heart_beat', 'user_id'],
                'user_login_durations_open_sessions_index'
            );
            $table->index('logged_in_at', 'user_login_durations_logged_in_at_index');
        });
    }

    /**
     * Drop the open-session and login time indexes from user login durations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('user_login_durations', function (Blueprint $table) {
            $table->dropIndex('user_login_durations_open_sessions_index');
            $table->dropIndex('user_login_durations_logged_in_at_index');
        });
    }
};
