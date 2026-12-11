<?php

use App\Enums\ArticleStatus;
use App\Enums\RoleName;
use App\Models\Agenda;
use App\Models\Article;
use App\Models\Media;
use App\Models\Service;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Pengguna di tes ini tidak diwajibkan 2FA kecuali tes yang menyalakannya.
    config(['security.two_factor.enforce' => false]);
});

it('keeps guests out', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('shows an empty page to a user without any permission, without computing any card', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('articles', null)
            ->where('agendas', null)
            ->where('services', null)
            ->where('media', null)
            ->where('shortcuts', ['article' => false, 'agenda' => false, 'media' => false])
            ->where('twoFactorRequired', false));
});

it('summarises articles per status, the review queue, and the latest edits for an editor', function () {
    Article::factory()->count(2)->create(['status' => ArticleStatus::Submitted]);
    Article::factory()->create(['status' => ArticleStatus::ReadyToPublish]);
    Article::factory()->count(3)->create(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);
    $latest = Article::factory()->create(['status' => ArticleStatus::Draft, 'title' => 'Draf paling baru', 'updated_at' => now()->addMinute()]);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.mine_only', false)
            ->where('articles.queue.submitted', 2)
            ->where('articles.queue.ready_to_publish', null)
            ->where('articles.statuses', fn ($statuses) => collect($statuses)->pluck('count', 'value')->only(['draft', 'submitted', 'ready_to_publish', 'published', 'archived'])->all() === [
                'draft' => 1, 'submitted' => 2, 'ready_to_publish' => 1, 'published' => 3, 'archived' => 0,
            ])
            ->has('articles.recent', 5)
            ->where('articles.recent.0.title', 'Draf paling baru')
            ->where('articles.recent.0.url', route('admin.articles.edit', $latest)));
});

it('shows the publisher both queues', function () {
    Article::factory()->create(['status' => ArticleStatus::Submitted]);
    Article::factory()->count(2)->create(['status' => ArticleStatus::ReadyToPublish]);

    $this->actingAs(userWithRole(RoleName::Approver))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.queue.submitted', 1)
            ->where('articles.queue.ready_to_publish', 2));
});

it('limits a contributor to their own articles and gives them no review queue', function () {
    $kontributor = userWithRole(RoleName::Kontributor);
    Article::factory()->for($kontributor, 'author')->create(['status' => ArticleStatus::RevisionRequired, 'title' => 'Punya saya']);
    Article::factory()->count(4)->create(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);

    $this->actingAs($kontributor)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.mine_only', true)
            ->where('articles.queue', ['submitted' => null, 'ready_to_publish' => null])
            ->has('articles.recent', 1)
            ->where('articles.recent.0.title', 'Punya saya')
            ->where('articles.statuses', fn ($statuses) => collect($statuses)->sum('count') === 1)
            // Kontributor tidak mengelola agenda dan layanan, tetapi boleh mengunggah gambar.
            ->where('agendas', null)
            ->where('services', null)
            ->has('media')
            ->where('shortcuts.media', true));
});

it('counts services, upcoming agendas, and library images that lack alt text', function () {
    Service::factory()->count(3)->create(['is_published' => true]);
    Service::factory()->count(2)->create(['is_published' => false]);
    Agenda::factory()->create(['title' => 'Apel pagi', 'start_at' => now()->addDays(2), 'end_at' => null, 'is_published' => true]);
    Agenda::factory()->create(['title' => 'Sudah lewat', 'start_at' => now()->subWeek(), 'end_at' => now()->subWeek()->addHour()]);
    Agenda::factory()->create(['title' => 'Draf agenda', 'start_at' => now()->addDays(3), 'is_published' => false]);
    Media::factory()->create(['alt' => null]);
    Media::factory()->create(['alt' => '']);
    Media::factory()->create(['alt' => 'Warga menerima paket']);

    $this->actingAs(userWithRole(RoleName::Editor))
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('services', ['total' => 5, 'published' => 3])
            ->where('agendas.total', 1)
            ->where('agendas.upcoming.0.title', 'Apel pagi')
            ->where('media', ['total' => 3, 'without_alt' => 2])
            ->where('shortcuts', ['article' => true, 'agenda' => true, 'media' => true]));
});

it('sends a viewer to the review page for articles they cannot edit', function () {
    $published = Article::factory()->create(['status' => ArticleStatus::Published, 'published_at' => now()->subDay()]);
    $editor = userWithRole(RoleName::Editor);

    $this->actingAs($editor)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.recent.0.url', fn (string $url) => in_array($url, [
                route('admin.articles.edit', $published),
                route('admin.articles.show', $published),
            ], true)));
});

it('tells privileged users without 2fa why they are being asked to enable it', function () {
    config(['security.two_factor.enforce' => true]);

    $approver = userWithRole(RoleName::Approver);

    $this->actingAs($approver)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', true));

    $approver->forceFill(['two_factor_confirmed_at' => now()])->save();

    $this->actingAs($approver->fresh())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('twoFactorRequired', false));
});
