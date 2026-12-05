<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentType;
use App\Enums\RequestStatus;
use App\Filament\Resources\ServiceRequests\Pages\ViewServiceRequest;
use App\Filament\Support\RequestTimeline;
use App\Models\RequestAssignment;
use App\Models\RequestView;
use App\Models\ServiceRequest;
use App\Support\StaffDisplayName;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\CrmTestCase;

class RepresentativeStaffNamePrivacyTest extends CrmTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_request_page_hides_other_staff_names_from_representative(): void
    {
        $representative = $this->staff('representative', ['name' => 'هما رویایی']);
        $expert = $this->staff('expert', ['name' => 'محمد']);
        $auditor = $this->staff('auditor', ['name' => 'تینا سرگل زایی']);

        $request = ServiceRequest::factory()->create([
            'status' => RequestStatus::Assigned,
            'current_owner_id' => $expert->id,
            'internal_submitted_by_id' => $representative->id,
        ]);

        $assignment = RequestAssignment::query()->create([
            'service_request_id' => $request->id,
            'from_user_id' => $auditor->id,
            'to_user_id' => $expert->id,
            'assignment_type' => AssignmentType::Initial,
            'status' => AssignmentStatus::Active,
            'active_lock' => $request->id,
        ]);

        $request->withinWorkflow(function () use ($request, $assignment): void {
            $request->current_assignment_id = $assignment->id;
            $request->save();
        });

        RequestView::query()->create([
            'service_request_id' => $request->id,
            'assignment_id' => $assignment->id,
            'user_id' => $representative->id,
            'kind' => 'staff',
            'first_viewed_at' => now(),
            'last_viewed_at' => now(),
            'view_count' => 5,
        ]);
        RequestView::query()->create([
            'service_request_id' => $request->id,
            'assignment_id' => $assignment->id,
            'user_id' => $expert->id,
            'kind' => 'assignee',
            'first_viewed_at' => now(),
            'last_viewed_at' => now(),
            'view_count' => 3,
        ]);
        RequestView::query()->create([
            'service_request_id' => $request->id,
            'assignment_id' => 0,
            'user_id' => $auditor->id,
            'kind' => 'staff',
            'first_viewed_at' => now(),
            'last_viewed_at' => now(),
            'view_count' => 1,
        ]);

        $header = RequestTimeline::header($request->refresh(), $representative);
        $this->assertSame('کارشناس', $header['owner']);

        $events = RequestTimeline::events($request, $representative);
        $titles = $events->pluck('title')->implode(' ');
        $actors = $events->pluck('actor')->implode(' ');

        $this->assertStringNotContainsString('محمد', $titles.' '.$actors);
        $this->assertStringNotContainsString('تینا سرگل زایی', $titles.' '.$actors);
        $this->assertStringContainsString('کارشناس', $titles);

        $this->actingAs($representative);

        Livewire::test(ViewServiceRequest::class, ['record' => $request->id])
            ->assertOk()
            ->assertSee('هما رویایی')
            ->assertDontSee('محمد')
            ->assertDontSee('تینا سرگل زایی')
            ->assertSee('کارشناس')
            ->assertSee('ناظر');
    }

    public function test_table_owner_column_uses_role_label_for_representative(): void
    {
        $representative = $this->staff('representative', ['name' => 'هما رویایی']);
        $expert = $this->staff('expert', ['name' => 'محمد']);

        $this->assertSame('کارشناس', StaffDisplayName::for($expert, $representative));
        $this->assertSame('هما رویایی', StaffDisplayName::for($representative, $representative));
    }
}
