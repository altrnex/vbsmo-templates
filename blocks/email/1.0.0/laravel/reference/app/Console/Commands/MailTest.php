<?php

namespace App\Console\Commands;

use App\Mail\ApplicationMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class MailTest extends Command
{
    protected $signature = 'vbsmo:mail-test {to}';

    protected $description = 'Send a test message with the configured application mailer';

    public function handle(): int
    {
        $address = $this->argument('to');
        if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }

        Mail::to($address)->send(new ApplicationMail('Application mail test', 'Your application mail is working.'));

        return self::SUCCESS;
    }
}
