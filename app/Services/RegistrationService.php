<?php

namespace App\Services;

use App\Models\Participant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    private const REFERENCE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private Settings $settings,
        private EditTokens $editTokens,
        private IdentityDocuments $documents,
        private ActivityLogger $activity,
    ) {}

    /**
     * Register a participant and return the participant with the raw edit token.
     *
     * @param  array{full_name: string, phone_number: string, public_display_consent: bool}  $data
     * @return array{participant: Participant, token: string}
     */
    public function register(array $data, UploadedFile $document): array
    {
        return DB::transaction(function () use ($data, $document) {
            $participant = Participant::query()->create([
                'registration_reference' => $this->newReference(),
                'full_name' => $data['full_name'],
                'phone_number' => $data['phone_number'],
                'public_display_consent' => $data['public_display_consent'],
                'consent_recorded_at' => now(),
                'registered_at' => now(),
            ]);

            $participant->contribution()->create([
                'required_amount' => $this->settings->contributionAmount(),
            ]);

            $token = $this->editTokens->issue($participant);

            $this->documents->store($participant, $document);

            $this->activity->log('participant.registered', $participant, newValues: [
                'registration_reference' => $participant->registration_reference,
                'public_display_consent' => $participant->public_display_consent,
            ]);

            return ['participant' => $participant, 'token' => $token];
        });
    }

    /**
     * A short, non-sequential, human-friendly reference such as UWK-7K3QHD.
     */
    public function newReference(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < 6; $i++) {
                $code .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
            }

            $reference = 'UWK-'.$code;
        } while (Participant::query()->where('registration_reference', $reference)->exists());

        return $reference;
    }
}
