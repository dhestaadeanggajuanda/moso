<?php

use App\Enums\RoleName;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['security.two_factor.enforce' => true]);
});

it('sends privileged users without 2fa to the security page', function (RoleName $role) {
    $this->actingAs(userWithRole($role))
        ->get(route('admin.articles.index'))
        ->assertRedirect(route('security.edit'));
})->with([RoleName::SuperAdmin, RoleName::Approver]);

it('lets privileged users with confirmed 2fa through', function () {
    $approver = userWithRole(RoleName::Approver);
    $approver->forceFill(['two_factor_confirmed_at' => now()])->save();

    $this->actingAs($approver)
        ->get(route('admin.articles.index'))
        ->assertOk();
});

it('does not require 2fa from editors and kontributors', function (RoleName $role) {
    $this->actingAs(userWithRole($role))
        ->get(route('admin.articles.index'))
        ->assertOk();
})->with([RoleName::Editor, RoleName::Kontributor]);

describe('security page explanation', function () {
    it('tells a privileged user without 2fa why the admin panel is locked', function (RoleName $role) {
        $this->actingAs(userWithRole($role))
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/Security')
                ->where('twoFactorRequired', true)
                ->where('twoFactorRoles', ['Super Admin', 'Approver']));
    })->with([RoleName::SuperAdmin, RoleName::Approver]);

    it('does not show the warning once 2fa is confirmed', function () {
        $approver = userWithRole(RoleName::Approver);
        $approver->forceFill(['two_factor_confirmed_at' => now()])->save();

        $this->actingAs($approver)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', false));
    });

    it('does not show the warning to roles that do not need 2fa', function () {
        $this->actingAs(userWithRole(RoleName::Editor))
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', false));
    });
});
