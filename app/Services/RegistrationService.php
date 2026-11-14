<?php

namespace App\Services;

use App\Enums\ContributionMode;
use App\Models\Admin;
use App\Models\Event;
use App\Models\Member;
use App\Models\Participant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    private const REFERENCE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private IdentityDocuments $documents,
        private ActivityLogger $activity,
    ) {}

    /**
     * Add a member to an event. An existing member is reused when given
     * explicitly or when the phone number matches.
     *
     * @param  array{full_name?: ?string, phone_number?: ?string, member?: ?Member, expected_amount?: ?int, public_display_consent: bool}  $data
     */
    public function register(Event $event, array $data, ?UploadedFile $document = null, ?Admin $admin = null): Participant
    {
        return DB::transaction(function () use ($event, $data, $document, $admin) {
            $member = $this->resolveMember($data);

            if ($event->participants()->where('member_id', $member->id)->exists()) {
                throw ValidationException::withMessages([
                    isset($data['member']) ? 'member_id' : 'phone_number' => 'Mtu huyu tayari yupo kwenye tukio hili.',
                ]);
            }

            $participant = new Participant([
                'registration_reference' => $this->newReference(),
                'expected_amount' => $this->expectedAmount($event, $data['expected_amount'] ?? null),
                'public_display_consent' => $data['public_display_consent'],
                'consent_recorded_at' => now(),
                'registered_at' => now(),
            ]);
            $participant->event()->associate($event);
            $participant->member()->associate($member);
            $participant->registered_by = $admin?->id;
            $participant->save();

            if ($document !== null) {
                $this->documents->store($participant, $document);
            }

            $this->activity->log($admin ? 'participant.added' : 'participant.registered', $participant, newValues: [
                'event' => $event->name,
                'registration_reference' => $participant->registration_reference,
                'expected_amount' => $participant->expected_amount,
            ], admin: $admin, member: $admin ? null : $member);

            return $participant;
        });
    }

    /**
     * Fixed events always use the event amount unless an administrator
     * overrides it; pledges use the participant's ahadi; voluntary has none.
     */
    private function expectedAmount(Event $event, ?int $given): ?int
    {
        return match ($event->contribution_mode) {
            ContributionMode::Fixed => $given ?? (int) $event->default_amount,
            ContributionMode::Pledge => $given,
            ContributionMode::Voluntary => null,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveMember(array $data): Member
    {
        if (($data['member'] ?? null) instanceof Member) {
            return $data['member'];
        }

        $phone = $data['phone_number'] ?? null;

        if ($phone !== null && $existing = Member::query()->where('phone_number', $phone)->first()) {
            return $existing;
        }

        return Member::query()->create([
            'full_name' => $data['full_name'],
            'phone_number' => $phone,
        ]);
    }

    /**
     * A short, non-sequential reference such as UWK-7K3QHD.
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
