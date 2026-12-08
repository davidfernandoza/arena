<?php

namespace Tests\Feature;

use App\Enums\NotificationEvent;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ArenaNotification;
use App\Notifications\InvitationNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailCodeNotification;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/**
 * Todos los correos salen con la plantilla de Arena en HTML + texto plano y sin
 * enlaces con tokens (los códigos van en el cuerpo, no en la URL).
 */
class MailFormatTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Envía la notificación por el mailer "array" y devuelve el correo armado.
     */
    private function send(object $notifiable, Notification $notification): Email
    {
        NotificationFacade::sendNow($notifiable, $notification);

        return app('mailer')->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    }

    public function test_every_email_has_branded_html_and_plain_text_without_token_links(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create(['full_name' => 'Ana Pérez']);
        $invitation = (new Invitation)->forceFill([
            'id_company' => $user->id_company,
            'id_role' => Role::findByName('cliente', 'web')->id,
            'full_name' => 'Luis Gómez',
            'email' => 'luis@example.com',
            'expires_at' => now()->addDay(),
            'token_hash' => Invitation::hashCode('ABCD2345'),
        ]);
        $invitation->save();

        $emails = [
            'verify' => [$this->send($user, new VerifyEmailCodeNotification('123456')), '123456'],
            'reset' => [$this->send($user, new ResetPasswordNotification('654321')), '654321'],
            'invitation' => [$this->send(NotificationFacade::route('mail', 'luis@example.com'), new InvitationNotification($invitation, 'ABCD2345')), 'Terminar mi registro'],
            'notice' => [$this->send($user, new ArenaNotification(NotificationEvent::TaskAssigned, 'Te asignaron una tarea.', url('/projects/1'))), 'Te asignaron una tarea.'],
        ];

        foreach ($emails as $name => [$email, $content]) {
            $html = (string) $email->getHtmlBody();
            $text = (string) $email->getTextBody();

            $this->assertStringContainsString('<table', $html, "{$name}: falta HTML");
            $this->assertStringContainsString('images/arena-mark.png', $html, "{$name}: falta el logo");
            $this->assertStringContainsString($content, $html, "{$name}: HTML sin contenido");
            $this->assertNotSame('', trim($text), "{$name}: falta texto plano");
            $this->assertStringNotContainsString('<', $text, "{$name}: el texto plano tiene HTML");
            $this->assertStringContainsString($content, $text, "{$name}: texto plano sin contenido");
            $this->assertDoesNotMatchRegularExpression('#https?://\S*(token|/[A-Za-z0-9]{40,})#', $html.$text, "{$name}: tiene un enlace con token");
        }

        // La invitación ya no muestra el código: solo el botón.
        $this->assertStringNotContainsString('ABCD2345', (string) $emails['invitation'][0]->getHtmlBody());
        $this->assertStringNotContainsString('ABCD2345', (string) $emails['invitation'][0]->getTextBody());
    }
}
