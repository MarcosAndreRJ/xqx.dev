<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function userWithFlag(bool $mustChange): User
    {
        $user = User::factory()->create();
        $user->forceFill(['must_change_password' => $mustChange])->save();

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/senha')->assertRedirect(route('admin.login'));
    }

    public function test_login_page_is_public(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Entrar');
    }

    public function test_correct_credentials_log_in(): void
    {
        $user = $this->userWithFlag(false);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_fails(): void
    {
        $user = $this->userWithFlag(false);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => $user->email, 'password' => 'senha-errada'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        $user = $this->userWithFlag(false);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'errada']);
        }

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();

    }

    public function test_user_with_must_change_password_is_forced_to_password_page(): void
    {
        $user = $this->userWithFlag(true);

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect(route('admin.password.edit'));

        $this->actingAs($user)
            ->get('/admin/senha')
            ->assertOk();
    }

    public function test_user_with_flag_can_logout(): void
    {
        $user = $this->userWithFlag(true);

        $this->actingAs($user)
            ->post('/admin/logout')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_password_change_works_and_clears_flag(): void
    {
        $user = $this->userWithFlag(true);

        $this->actingAs($user)
            ->post('/admin/senha', [
                'current_password' => 'password',
                'password' => 'nova-senha-forte-123',
                'password_confirmation' => 'nova-senha-forte-123',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $user->refresh();

        $this->assertFalse((bool) $user->must_change_password);
        $this->assertTrue(Hash::check('nova-senha-forte-123', $user->password));
    }

    public function test_password_change_rejects_mudar(): void
    {
        $user = $this->userWithFlag(true);

        $this->actingAs($user)
            ->from('/admin/senha')
            ->post('/admin/senha', [
                'current_password' => 'password',
                'password' => 'mudar',
                'password_confirmation' => 'mudar',
            ])
            ->assertRedirect('/admin/senha')
            ->assertSessionHasErrors('password');

        $user->refresh();

        $this->assertTrue((bool) $user->must_change_password);
    }
}
