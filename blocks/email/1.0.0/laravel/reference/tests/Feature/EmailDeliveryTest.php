<?php

namespace Tests\Feature;

use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\TestCase;

class EmailDeliveryTest extends TestCase
{
    public function test_smtp_resolves_and_test_command_writes_a_log_message(): void
    {
        $this->assertInstanceOf(EsmtpTransport::class, app('mail.manager')->mailer('smtp')->getSymfonyTransport());
        $path = tempnam(sys_get_temp_dir(), 'mail-test-');
        try {
            config(['mail.default' => 'log', 'mail.mailers.log.channel' => 'mail-test',
                'logging.channels.mail-test' => ['driver' => 'single', 'path' => $path]]);
            $this->artisan('vbsmo:mail-test', ['to' => 'recipient@example.test'])->assertSuccessful();
            $message = file_get_contents($path);
            $this->assertStringContainsString('recipient@example.test', $message);
            $this->assertStringContainsString('Your application mail is working.', $message);
        } finally {
            unlink($path);
        }
    }
}
