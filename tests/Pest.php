<?php

use App\Models\Admin;
use App\Models\Event;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * A trip-style event: fixed amount, members join themselves, ID required.
 *
 * @param  array<string, mixed>  $attributes
 */
function selfRegistrationEvent(array $attributes = [], bool $requiresId = true): Event
{
    return Event::factory()->fixed(40000)->withSelfRegistration($requiresId)->create($attributes)->fresh();
}

/**
 * Log in as a member who has already changed the default password.
 */
function actingAsMember(?Member $member = null): Member
{
    $member ??= Member::factory()->activated()->create();

    test()->actingAs($member, 'member');

    return $member;
}

function actingAsAdmin(?Admin $admin = null): Admin
{
    $admin ??= Admin::factory()->create();

    test()->actingAs($admin, 'admin');

    return $admin;
}

function actingAsSuperAdmin(): Admin
{
    return actingAsAdmin(Admin::factory()->superAdmin()->create());
}

function fakeIdImage(string $name = 'kitambulisho.jpg'): UploadedFile
{
    return UploadedFile::fake()->image($name, 600, 400);
}

function fakeIdPdf(string $name = 'kitambulisho.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
}
