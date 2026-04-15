<?php

use App\Services\CountryDetector;

test('detects United States from NYC coordinates', function () {
    expect(CountryDetector::detect(40.7128, -74.0060))->toBe('US');
});

test('detects United States from San Francisco coordinates', function () {
    expect(CountryDetector::detect(37.7749, -122.4194))->toBe('US');
});

test('detects United Kingdom from London coordinates', function () {
    expect(CountryDetector::detect(51.5074, -0.1278))->toBe('GB');
});

test('detects Japan from Tokyo coordinates', function () {
    expect(CountryDetector::detect(35.6762, 139.6503))->toBe('JP');
});

test('detects Australia from Sydney coordinates', function () {
    expect(CountryDetector::detect(-33.8688, 151.2093))->toBe('AU');
});

test('detects Brazil from Sao Paulo coordinates', function () {
    expect(CountryDetector::detect(-23.5505, -46.6333))->toBe('BR');
});

test('returns null for null latitude', function () {
    expect(CountryDetector::detect(null, -74.0060))->toBeNull();
});

test('returns null for null longitude', function () {
    expect(CountryDetector::detect(40.7128, null))->toBeNull();
});

test('returns null for both null coordinates', function () {
    expect(CountryDetector::detect(null, null))->toBeNull();
});

test('returns null for coordinates in the ocean', function () {
    expect(CountryDetector::detect(0.0, 0.0))->toBeNull();
});

test('countries returns an array of country names keyed by code', function () {
    $countries = CountryDetector::countries();

    expect($countries)->toBeArray()
        ->and($countries['US'])->toBe('United States')
        ->and($countries['GB'])->toBe('United Kingdom');
});

test('name returns the display name for a known code', function () {
    expect(CountryDetector::name('US'))->toBe('United States');
});

test('name returns the code itself for an unknown code', function () {
    expect(CountryDetector::name('XX'))->toBe('XX');
});
