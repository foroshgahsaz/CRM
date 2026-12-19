<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        User::query()
            ->whereNotNull('mobile')
            ->where('mobile', '!=', '')
            ->orderBy('id')
            ->each(fn (User $user) => Customer::syncNameFromStaff($user));
    }

    public function down(): void
    {
        //
    }
};
