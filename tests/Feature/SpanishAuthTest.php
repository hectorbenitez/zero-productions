<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SpanishAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_in_spanish(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Recordarme')
            ->assertSee('¿Olvidaste tu contraseña?')
            ->assertDontSee('Remember me');
    }

    public function test_failed_login_message_is_in_spanish(): void
    {
        User::factory()->create(['email' => 'hector@example.com']);

        $this->from('/login')
            ->post('/login', ['email' => 'hector@example.com', 'password' => 'mala'])
            ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);
    }

    public function test_profile_page_and_default_validation_are_in_spanish(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('Cambiar contraseña')
            ->assertDontSee('Update Password');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'nueva-clave-123',
                'password_confirmation' => 'otra',
            ])
            ->assertSessionHasErrorsIn('updatePassword', [
                'password' => 'La confirmación de contraseña no coincide.',
            ]);
    }

    public function test_reset_email_is_in_spanish(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Restablece tu contraseña de Zero Productions'
                && $mail->actionText === 'Restablecer contraseña';
        });
    }
}
