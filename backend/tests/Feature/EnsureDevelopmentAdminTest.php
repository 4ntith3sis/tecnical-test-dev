<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EnsureDevelopmentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_development_admin_is_created_once_and_existing_credentials_are_not_reset(): void
    {
        Artisan::call('deskora:ensure-development-admin');
        $admin = User::where('email', 'admin@deskora.id')->firstOrFail();
        $this->assertTrue(Hash::check('admin123', $admin->password));

        $admin->update(['password' => Hash::make('custom-password')]);
        Artisan::call('deskora:ensure-development-admin');
        $this->assertTrue(Hash::check('custom-password', $admin->fresh()->password));
        $this->assertSame(1, User::where('email', 'admin@deskora.id')->count());
    }
}
