<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Filament\Resources\ServiceRequests\Pages\ListServiceRequests;
use App\Filament\Resources\ServiceRequests\Pages\ViewServiceRequest;
use App\Models\ServiceRequest;
use App\Services\AssignmentService;
use App\Services\RequestSubmissionService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\CrmTestCase;

class CallbackRequestQueueTest extends CrmTestCase
{
    public function test_expert_sees_unassigned_callback_request_and_can_take_it(): void
    {
        $expert = $this->staff('expert');
        $other = $this->staff('expert');
        $representative = $this->staff('representative');

        $request = app(RequestSubmissionService::class)->submitPublicCallback(
            'فرزاد صدقی انتخاب ارومیه',
            '09123335566',
            'callback-queue-1',
        );

        $this->assertSame('callback', $request->requestType->slug);
        $this->assertSame(RequestStatus::PendingAssignment, $request->status);
        $this->assertNull($request->current_owner_id);

        $this->assertTrue(Gate::forUser($expert)->allows('view', $request));
        $this->assertTrue(Gate::forUser($expert)->allows('viewSensitive', $request));
        $this->assertTrue(Gate::forUser($expert)->allows('takeUnassigned', $request));
        $this->assertFalse(Gate::forUser($representative)->allows('view', $request));
        $this->assertFalse(Gate::forUser($representative)->allows('takeUnassigned', $request));

        $visibleToExpert = ServiceRequest::query()->visibleTo($expert)->pluck('id');
        $visibleToRepresentative = ServiceRequest::query()->visibleTo($representative)->pluck('id');

        $this->assertTrue($visibleToExpert->contains($request->id));
        $this->assertFalse($visibleToRepresentative->contains($request->id));

        $this->actingAs($expert)->get('/admin/service-requests/'.$request->id)->assertOk();
        $this->actingAs($representative)->get('/admin/service-requests/'.$request->id)->assertNotFound();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($expert);
        Livewire::test(ViewServiceRequest::class, ['record' => $request->id])
            ->assertOk()
            ->assertActionVisible('takeUnassigned')
            ->assertSee('پذیرش درخواست');
        Livewire::test(ListServiceRequests::class)
            ->assertOk()
            ->assertActionVisible('create')
            ->assertSee('پذیرش درخواست')
            ->assertSee('در انتظار تخصیص')
            ->assertActionVisible(TestAction::make('takeUnassigned')->table($request));

        $this->assertTrue($expert->can('requests.create_internal'));

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $expert->id,
        ]);

        app(AssignmentService::class)->takeUnassigned($request, $expert);
        $request->refresh();

        $this->assertSame($expert->id, $request->current_owner_id);
        $this->assertSame(RequestStatus::Assigned, $request->status);
        $this->assertFalse(Gate::forUser($other)->allows('view', $request));
        $this->assertFalse(Gate::forUser($other)->allows('takeUnassigned', $request));

        $this->expectException(AuthorizationException::class);
        app(AssignmentService::class)->takeUnassigned($request->refresh(), $other);
    }
}
