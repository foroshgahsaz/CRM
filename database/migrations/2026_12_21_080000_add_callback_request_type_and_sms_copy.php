<?php

use App\Models\MessageTemplate;
use App\Models\RequestType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('request_types')) {
            RequestType::ensureCallback();
        }

        if (Schema::hasTable('message_templates')) {
            MessageTemplate::query()
                ->where('event_key', 'request_submitted')
                ->where('body', '{company_name}: درخواست شما ثبت شد. کد رهگیری: {tracking_code}')
                ->update([
                    'body' => '{company_name}: درخواست شما ثبت شد. کد رهگیری: {tracking_code}. کارشناسان ما به‌زودی با شما تماس می‌گیرند.',
                ]);
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            foreach (['requests.take_unassigned', 'requests.view_sensitive'] as $name) {
                Permission::query()->firstOrCreate([
                    'name' => $name,
                    'guard_name' => 'web',
                ]);
            }

            $expert = Role::query()->where('name', 'expert')->where('guard_name', 'web')->first();

            if ($expert !== null) {
                $expert->givePermissionTo(['requests.take_unassigned', 'requests.view_sensitive']);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        //
    }
};
