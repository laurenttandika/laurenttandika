<?php

namespace App\Console\Commands;

use App\Services\Settings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;

#[Signature('uwaka:participant-password')]
#[Description('Weka au badilisha nenosiri la pamoja la usajili wa washiriki.')]
class SetParticipantPassword extends Command
{
    public function handle(Settings $settings): int
    {
        $password = password('Nenosiri jipya la washiriki (angalau herufi 8)', required: true);
        $confirmation = password('Rudia nenosiri', required: true);

        if (mb_strlen($password) < 8) {
            $this->error('Nenosiri lazima liwe na angalau herufi 8.');

            return self::FAILURE;
        }

        if (! hash_equals($password, $confirmation)) {
            $this->error('Manenosiri hayalingani.');

            return self::FAILURE;
        }

        $settings->setParticipantPassword($password);

        $this->info('Nenosiri la washiriki limehifadhiwa (kama hash salama).');

        return self::SUCCESS;
    }
}
