<?php

use App\Models\MessageTemplate;
use App\Support\SmsIrPattern;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('message_templates')) {
            return;
        }

        $template = MessageTemplate::query()->where('event_key', 'request_submitted')->first();

        if ($template === null) {
            return;
        }

        $stored = $template->sms_ir_parameter_map;
        $clean = is_array($stored)
            ? SmsIrPattern::sanitizeStoredMap($stored, $template->allowed_variables ?? [])
            : [];

        if ($clean === []) {
            $template->update([
                'sms_ir_parameter_map' => ['tracking_code' => 'CODE'],
            ]);
        }
    }

    public function down(): void
    {
        //
    }
};
