<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authorised staff can visit the dashboard', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $permission = \Spatie\Permission\Models\Permission::findOrCreate(
        'access-admin',
        'web'
    );

    $user->givePermissionTo($permission);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});


test('authenticated users without admin permission cannot visit the dashboard', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user);

    $this->get(route('dashboard'))->assertForbidden();
});
