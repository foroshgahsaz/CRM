<?php

namespace Tests\Unit;

use App\Support\StaffDisplayName;
use Tests\CrmTestCase;

class StaffDisplayNameTest extends CrmTestCase
{
    public function test_representative_sees_own_name_and_role_labels_for_others(): void
    {
        $representative = $this->staff('representative', ['name' => 'هما رویایی']);
        $expert = $this->staff('expert', ['name' => 'محمد']);
        $auditor = $this->staff('auditor', ['name' => 'تینا سرگل زایی']);

        $this->assertSame('هما رویایی', StaffDisplayName::for($representative, $representative));
        $this->assertSame('کارشناس', StaffDisplayName::for($expert, $representative));
        $this->assertSame('ناظر', StaffDisplayName::for($auditor, $representative));
        $this->assertSame('ک', StaffDisplayName::initial($expert, $representative));
    }

    public function test_auditor_and_admin_still_see_real_names(): void
    {
        $representative = $this->staff('representative', ['name' => 'هما رویایی']);
        $expert = $this->staff('expert', ['name' => 'محمد']);
        $auditor = $this->staff('auditor', ['name' => 'تینا سرگل زایی']);
        $admin = $this->staff('system_administrator', ['name' => 'مدیر عملیاتی']);

        $this->assertSame('محمد', StaffDisplayName::for($expert, $auditor));
        $this->assertSame('هما رویایی', StaffDisplayName::for($representative, $admin));
        $this->assertTrue(StaffDisplayName::viewerMaySeeStaffNames($auditor));
        $this->assertFalse(StaffDisplayName::viewerMaySeeStaffNames($representative));
    }
}
