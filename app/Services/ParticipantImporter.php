<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Event;
use App\Models\Member;
use App\Support\PhoneNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Imports participants into an event from an Excel or CSV file.
 *
 * Accounts are matched by normalised phone number; new accounts get the
 * default password (12345678) and existing passwords are never touched.
 * Imported participants are approved straight away, and nobody is added
 * to the same event twice.
 */
class ParticipantImporter
{
    public const MAX_ROWS = 2000;

    /**
     * Accepted column headings (lower case, letters only).
     *
     * @var array<string, list<string>>
     */
    private const HEADINGS = [
        'name' => ['jina', 'jinakamili', 'majina', 'name', 'fullname', 'jinalamshiriki'],
        'phone' => ['simu', 'nambayasimu', 'namba', 'phone', 'phonenumber', 'mobile', 'tel', 'nambasimu'],
        'amount' => ['kiasi', 'ahadi', 'amount', 'expectedamount', 'mchango'],
    ];

    public function __construct(
        private RegistrationService $registrations,
        private ActivityLogger $activity,
    ) {}

    /**
     * @return array{created: int, linked: int, approved: int, duplicates: int, skipped: array<int, string>}
     */
    public function import(Event $event, UploadedFile $file, Admin $admin): array
    {
        $rows = $this->readRows($file);
        $columns = $this->detectColumns(array_shift($rows) ?? []);

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => 'Faili lina safu nyingi mno (zaidi ya '.number_format(self::MAX_ROWS).').']);
        }

        $result = ['created' => 0, 'linked' => 0, 'approved' => 0, 'duplicates' => 0, 'skipped' => []];

        DB::transaction(function () use ($event, $admin, $rows, $columns, &$result) {
            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;
                $name = Str::squish((string) ($row[$columns['name']] ?? ''));
                $rawPhone = trim((string) ($row[$columns['phone']] ?? ''));

                if ($name === '' && $rawPhone === '') {
                    continue;
                }

                $phone = PhoneNumber::normalize($rawPhone);

                if ($phone === null) {
                    $result['skipped'][$rowNumber] = 'namba ya simu si sahihi';

                    continue;
                }

                $member = Member::query()->where('phone_number', $phone)->first();

                if ($member === null && mb_strlen($name) < 2) {
                    $result['skipped'][$rowNumber] = 'jina halipo';

                    continue;
                }

                $existing = $member ? $event->participants()->where('member_id', $member->id)->first() : null;

                if ($existing !== null) {
                    if ($existing->isApproved()) {
                        $result['duplicates']++;
                    } else {
                        $this->registrations->approve($existing, $admin);
                        $result['approved']++;
                    }

                    continue;
                }

                $member === null ? $result['created']++ : $result['linked']++;

                $this->registrations->register($event, [
                    'member' => $member,
                    'full_name' => Str::limit($name, 150, ''),
                    'phone_number' => $phone,
                    'expected_amount' => $this->amount($columns['amount'] !== null ? ($row[$columns['amount']] ?? null) : null),
                    'public_display_consent' => false,
                ], admin: $admin);
            }

            $this->activity->log('participants.imported', $event, newValues: [
                'created' => $result['created'],
                'linked' => $result['linked'],
                'approved' => $result['approved'],
                'duplicates' => $result['duplicates'],
                'skipped' => count($result['skipped']),
            ], admin: $admin);
        });

        return $result;
    }

    /**
     * @return list<list<mixed>>
     */
    private function readRows(UploadedFile $file): array
    {
        $import = new class implements ToArray
        {
            public function array(array $array): void {}
        };

        $sheets = Excel::toArray($import, $file);

        return array_values(array_map('array_values', $sheets[0] ?? []));
    }

    /**
     * @param  list<mixed>  $headings
     * @return array{name: int, phone: int, amount: ?int}
     */
    private function detectColumns(array $headings): array
    {
        $found = ['name' => null, 'phone' => null, 'amount' => null];

        foreach ($headings as $index => $heading) {
            $key = preg_replace('/[^a-z]/', '', mb_strtolower((string) $heading));

            foreach (self::HEADINGS as $column => $aliases) {
                if ($found[$column] === null && in_array($key, $aliases, true)) {
                    $found[$column] = $index;
                }
            }
        }

        if ($found['name'] === null || $found['phone'] === null) {
            throw ValidationException::withMessages(['file' => 'Safu ya kwanza lazima iwe na vichwa "Jina" na "Simu".']);
        }

        return $found;
    }

    private function amount(mixed $value): ?int
    {
        if (is_int($value) || is_float($value)) {
            return $value > 0 ? min((int) round($value), 100000000) : null;
        }

        $text = str_replace([',', ' ', 'TZS', 'tzs', 'Tsh', 'TSh'], '', (string) $value);

        return is_numeric($text) && (float) $text > 0 ? min((int) round((float) $text), 100000000) : null;
    }
}
