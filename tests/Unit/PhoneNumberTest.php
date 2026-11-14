<?php

use App\Support\PhoneNumber;

test('valid Tanzanian mobile numbers are normalised', function (string $input, string $expected) {
    expect(PhoneNumber::normalize($input))->toBe($expected);
})->with([
    ['0712345678', '+255712345678'],
    ['0612345678', '+255612345678'],
    ['+255712345678', '+255712345678'],
    ['255712345678', '+255712345678'],
    ['00255712345678', '+255712345678'],
    ['712345678', '+255712345678'],
    ['(0712) 345-678', '+255712345678'],
]);

test('invalid numbers are rejected', function (?string $input) {
    expect(PhoneNumber::normalize($input))->toBeNull();
})->with([
    null,
    '',
    '0222123456',
    '071234567',
    '07123456789',
    '+254712345678',
    '0712abc678',
    '0512345678',
]);

test('normalised numbers are displayed in local format', function () {
    expect(PhoneNumber::display('+255712345678'))->toBe('0712 345 678');
});
