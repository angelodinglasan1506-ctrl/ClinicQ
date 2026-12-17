<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\ClinicActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets users mark their own notifications as read', function () {
    $user = User::factory()->create();
    $user->role = UserRole::Patient;
    $user->save();
    $user->notify(new ClinicActivityNotification('Appointment confirmed.', route('dashboard')));
    $notification = $user->notifications()->firstOrFail();

    $this->actingAs($user)
        ->from(route('notifications.index'))
        ->post(route('notifications.read', $notification->id))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('prevents users from reading another account notification', function () {
    $owner = User::factory()->create();
    $owner->role = UserRole::Patient;
    $owner->save();
    $otherUser = User::factory()->create();
    $otherUser->role = UserRole::Patient;
    $otherUser->save();
    $owner->notify(new ClinicActivityNotification('Private notification.', route('dashboard')));
    $notification = $owner->notifications()->firstOrFail();

    $this->actingAs($otherUser)
        ->post(route('notifications.read', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

it('marks all of the current users notifications as read', function () {
    $user = User::factory()->create();
    $user->role = UserRole::Patient;
    $user->save();
    $user->notify(new ClinicActivityNotification('First update.', route('dashboard')));
    $user->notify(new ClinicActivityNotification('Second update.', route('dashboard')));
    $notifications = $user->notifications()->get();

    $this->actingAs($user)
        ->from(route('notifications.index'))
        ->post(route('notifications.read-all'))
        ->assertRedirect(route('notifications.index'));

    expect($notifications->every(fn ($notification): bool => $notification->fresh()->read_at !== null))->toBeTrue();
});
