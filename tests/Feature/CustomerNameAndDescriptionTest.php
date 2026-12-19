<?php

namespace Tests\Feature;

use App\Filament\Resources\ServiceRequests\Pages\ListServiceRequests;
use App\Filament\Resources\ServiceRequests\Pages\ViewServiceRequest;
use App\Models\Customer;
use App\Models\RequestType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\RequestSubmissionService;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\CrmTestCase;

class CustomerNameAndDescriptionTest extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_staff_name_is_preferred_over_a_shorter_customer_name_on_the_same_mobile(): void
    {
        $this->staff('representative', [
            'name' => 'زهرا حیدری انتخاب زرین شهر',
            'mobile' => '09136445610',
        ]);

        Customer::factory()->create([
            'full_name' => 'زهرا حیدری',
            'mobile' => '09136445610',
        ]);

        $admin = $this->staff('system_administrator');
        $request = $this->submitInternal($admin, 'زهرا حیدری', '09136445610', 'شرح کافی برای ثبت درخواست داخلی.');

        $this->assertSame(
            'زهرا حیدری انتخاب زرین شهر',
            $request->customer->fresh()->full_name,
        );
        $this->assertSame(
            'زهرا حیدری انتخاب زرین شهر',
            $request->customer->fresh()->displayName(),
        );
    }

    public function test_a_later_short_submission_does_not_shrink_an_existing_customer_name(): void
    {
        $admin = $this->staff('system_administrator');
        $this->submitInternal($admin, 'فرزاد صدقی انتخاب ارومیه', '09304910891', 'شرح کافی برای ثبت نام کامل.');
        $again = $this->submitInternal($admin, 'فرزاد صدقی', '09304910891', 'شرح کافی برای ثبت نام کوتاه.');

        $this->assertSame('فرزاد صدقی انتخاب ارومیه', $again->customer->fresh()->full_name);
    }

    public function test_saving_a_staff_user_copies_the_longer_name_onto_the_matching_customer(): void
    {
        $customer = Customer::factory()->create([
            'full_name' => 'زهرا حیدری',
            'mobile' => '09136445610',
        ]);

        $user = User::factory()->create([
            'name' => 'زهرا حیدری انتخاب زرین شهر',
            'mobile' => '09136445610',
        ]);

        $this->assertSame('زهرا حیدری انتخاب زرین شهر', $customer->fresh()->full_name);
        $this->assertSame('زهرا حیدری انتخاب زرین شهر', $user->fresh()->name);
    }

    public function test_request_list_shows_the_complete_customer_name(): void
    {
        $admin = $this->staff('system_administrator');
        $this->staff('representative', [
            'name' => 'زهرا حیدری انتخاب زرین شهر',
            'mobile' => '09136445610',
        ]);
        $this->submitInternal($admin, 'زهرا حیدری', '09136445610', 'شرح کافی برای نمایش نام در لیست.');

        $this->actingAs($admin);
        Livewire::test(ListServiceRequests::class)
            ->assertOk()
            ->assertSee('زهرا حیدری انتخاب زرین شهر');
    }

    public function test_internal_description_is_stored_and_shown_in_full(): void
    {
        $admin = $this->staff('system_administrator');
        $description = str_repeat('شرح کامل درخواست داخلی بدون کوتاه‌سازی. ', 80);
        $this->assertGreaterThan(600, mb_strlen($description));

        $request = $this->submitInternal($admin, 'مشتری شرح بلند', '09120009999', $description);

        $this->assertSame($description, $request->fresh()->description);

        $this->actingAs($admin);
        Livewire::test(ViewServiceRequest::class, ['record' => $request->id])
            ->assertOk()
            ->assertSee($description, false);
    }

    private function submitInternal(User $actor, string $fullName, string $mobile, string $description): ServiceRequest
    {
        return app(RequestSubmissionService::class)->submitInternal($actor, [
            'full_name' => $fullName,
            'mobile' => $mobile,
            'request_type_id' => RequestType::query()->firstOrFail()->id,
            'purchase_date' => now()->subDay()->toDateString(),
            'description' => $description,
            'priority' => 'normal',
            'fields' => [],
        ], []);
    }
}
