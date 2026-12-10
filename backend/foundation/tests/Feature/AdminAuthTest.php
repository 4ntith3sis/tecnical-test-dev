<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminAuthTest extends TestCase
{
    use RefreshDatabase;
    public function test_admin_can_login_view_self_and_logout(): void
    {
        $admin=User::create(['name'=>'Admin','email'=>'admin@example.test','password'=>'Password!123']);
        $login=$this->postJson('/api/admin/auth/login',['email'=>$admin->email,'password'=>'Password!123'])->assertOk()->assertJsonPath('success',true);
        $token=$login->json('data.token');
        $this->withToken($token)->getJson('/api/admin/auth/me')->assertOk()->assertJsonPath('data.email',$admin->email);
        $this->withToken($token)->postJson('/api/admin/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/admin/auth/me')->assertUnauthorized();
    }
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('t', 32))]);
        config(['cache.default' => 'array']);
    }
    public function test_wrong_password_and_unauthenticated_me_are_rejected(): void
    {
        User::create(['name'=>'Admin','email'=>'admin@example.test','password'=>'Password!123']);
        $this->postJson('/api/admin/auth/login',['email'=>'admin@example.test','password'=>'bad'])->assertUnprocessable();
        $this->getJson('/api/admin/auth/me')->assertUnauthorized();
    }
}
