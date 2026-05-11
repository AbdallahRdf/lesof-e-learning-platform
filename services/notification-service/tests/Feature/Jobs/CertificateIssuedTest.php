<?php

namespace Tests\Feature\Jobs;

use App\Jobs\CertificateIssued;
use App\Mail\CertificateIssuedMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CertificateIssuedTest extends TestCase
{
    public function test_it_sends_the_certificate_issued_email()
    {
        Mail::fake();

        $email = "johndoe@example.com";
        $fullName = "John Doe";
        $courseTitle = "Course Title Example";
        $downloadUrl = "/certificate/123";

        $job = new CertificateIssued($email, $fullName, $courseTitle, $downloadUrl);
        $job->handle();

        // Assert: Verify the Mail facade caught the correct Mailable
        Mail::assertSent(CertificateIssuedMail::class, function (CertificateIssuedMail $mail) use ($fullName, $courseTitle, $downloadUrl) {
            return $mail->fullName === $fullName
                && $mail->courseTitle === $courseTitle
                && $mail->downloadUrl === config('services.frontend.url') . $downloadUrl;
        });
    }
}
