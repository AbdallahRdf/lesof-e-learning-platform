<?php

namespace Tests\Feature\Jobs;

use Tests\TestCase;
use App\Jobs\PasswordResetRequested;
use App\Mail\PasswordResetMail;
use Illuminate\Support\Facades\Mail;

class PasswordResetRequestedTest extends TestCase
{
    public function test_it_sends_the_password_reset_email()
    {
        Mail::fake();

        $email = 'test@example.com';
        $token = 'secure-reset-token-123';

        $job = new PasswordResetRequested($email, $token);
        $job->handle();

        // Assert: Verify the Mail facade caught the correct Mailable
        Mail::assertSent(PasswordResetMail::class, function (PasswordResetMail $mail) use ($email, $token) {
            return $mail->email === $email && $mail->token === $token;
        });
    }
}