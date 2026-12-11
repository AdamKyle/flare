<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guide_quests', function (Blueprint $table) {
            $table->boolean('must_be_pledged_to_faction')->nullable();
            $table->boolean('must_be_assisting_npc')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('guide_quests', function (Blueprint $table) {
            $table->dropColumn([
                'must_be_pledged_to_faction',
                'must_be_assisting_npc',
            ]);
        });
    }
};
