<?php

namespace App\Services;

use App\Enums\ContributionMode;
use App\Enums\DocumentType;
use App\Enums\MembershipStatus;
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
     * explicitly or when the phone number matches; existing passwords are
     * never changed. Members applying themselves start as pending; people
     * added by an administrator are approved straight away.
     *
     * @param  array{full_name?: ?string, phone_number?: ?string, member?: ?Member, expected_amount?: ?int, public_display_consent: bool}  $data
     * @param  array<string, UploadedFile>  $documents  Uploads keyed by document type value.
     */
    public function register(Event $event, array $data, array $documents = [], ?Admin $admin = null): Participant
    {
        return DB::transaction(function () use ($event, $data, $documents, $admin) {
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
            $participant->forceFill($admin
                ? ['status' => MembershipStatus::Approved, 'reviewed_at' => now(), 'reviewed_by' => $admin->id]
                : ['status' => MembershipStatus::Pending]);
            $participant->save();

            foreach ($documents as $type => $file) {
                $this->documents->store($participant, $file, DocumentType::from($type));
            }

            $this->activity->log($admin ? 'participant.added' : 'participant.registered', $participant, newValues: [
                'event' => $event->name,
                'registration_reference' => $participant->registration_reference,
                'expected_amount' => $participant->expected_amount,
                'status' => $participant->status->value,
            ], admin: $admin, member: $admin ? null : $member);

            return $participant;
        });
    }

    /**
     * A new person applies to join an event from its registration link: their
     * account is created (password defaults to 12345678 when left blank) and
     * their application waits for administrator approval.
     *
     * @param  array{full_name: string, phone_number: string, password: ?string, expected_amount?: ?int, public_display_consent: bool}  $data
     * @param  array<string, UploadedFile>  $documents
     */
    public function registerNewApplicant(Event $event, array $data, array $documents = []): Participant
    {
        return DB::transaction(function () use ($event, $data, $documents) {
            $member = new Member([
                'full_name' => $data['full_name'],
                'phone_number' => $data['phone_number'],
            ]);
            $member->assignPassword($data['password'] ?? null, verifyIfPersonal: true);
            $member->last_login_at = now();
            $member->save();

            $this->activity->log('member.signed_up', $member, member: $member);

            return $this->register($event, [
                'member' => $member,
                'expected_amount' => $data['expected_amount'] ?? null,
                'public_display_consent' => $data['public_display_consent'],
            ], $documents);
        });
    }

    /**
     * Approve a pending (or previously rejected) application.
     */
    public function approve(Participant $participant, Admin $admin): void
    {
        $old = ['status' => $participant->status->value];

        $participant->forceFill([
            'status' => MembershipStatus::Approved,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
            'rejection_reason' => null,
        ])->save();

        $this->activity->log('participant.approved', $participant, $old, ['status' => MembershipStatus::Approved->value], admin: $admin);
    }

    public function reject(Participant $participant, Admin $admin, string $reason): void
    {
        $old = ['status' => $participant->status->value];

        $participant->forceFill([
            'status' => MembershipStatus::Rejected,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
            'rejection_reason' => $reason,
        ])->save();

        $this->activity->log('participant.rejected', $participant, $old, [
            'status' => MembershipStatus::Rejected->value,
            'rejection_reason' => $reason,
        ], admin: $admin);
    }

    /**
     * Fixed events always use the event amount unless an administrator
     * overrides it; pledges use the participant's ahadi; voluntary has none.
     */
    public function expectedAmount(Event $event, ?int $given): ?int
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
