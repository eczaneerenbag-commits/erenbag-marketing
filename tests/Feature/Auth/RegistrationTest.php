<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('registration screen redirects to login without an invitation', function () {
    $this->get(route('register'))->assertRedirect(route('login'));
});

test('registration screen includes team invitation context', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Laravel Team']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $owner->id,
    ]);

    $response = $this->get(route('register', ['invitation' => $invitation->code]));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/Register')
        ->where('teamInvitation.code', $invitation->code)
        ->where('teamInvitation.teamName', 'Laravel Team'),
    );
});

test('users without an invitation cannot register', function () {
    $this->post(route('register.store'), [
        'name' => 'Davetsiz',
        'email' => 'davetsiz@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'kvkk' => '1',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('new users can register', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    TeamInvitation::factory()->create(['team_id' => $team->id, 'email' => 'test@example.com', 'invited_by' => $owner->id]);

    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'kvkk' => '1',
    ]);

    $this->assertAuthenticated();

    $user = User::where('email', 'test@example.com')->first();
    expect($user->kvkk_onay_at)->not->toBeNull();
    $response->assertRedirect(route('panel.ozet'));
});

test('registration requires kvkk consent', function () {
    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'kvkk@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('kvkk');

    $this->assertGuest();
});
