<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Setting;

return new class extends Migration
{
    public function up(): void
    {
        Setting::where('group', 'system')->delete();
    }

    public function down(): void
    {
        // No down needed as we are removing unwanted data
    }
};
