<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mokhosh\Sms\Drivers\FarazSms;
use Mokhosh\Sms\Drivers\Kavenegar;
use Mokhosh\Sms\Drivers\NullDriver;
use Mokhosh\Sms\Drivers\SmsIr;
use Mokhosh\Sms\Enums\SmsProvider;
use Mokhosh\Sms\Facades\Sms;

use function Pest\Laravel\instance;

it('uses null driver by default', function () {
    $null = Mockery::mock(NullDriver::class)->makePartial();
    $null->shouldReceive('handle')->once();

    instance(NullDriver::class, $null);

    Sms::send('test message')
        ->to('09123456789');
});

it('can send sms using kavenegar', function () {
    $kavenegar = Mockery::mock(Kavenegar::class)->makePartial();
    $kavenegar->shouldReceive('handle')->once();

    instance(Kavenegar::class, $kavenegar);

    Sms::use(SmsProvider::Kavenegar)
        ->send('test message')
        ->to('09123456789');
});

it('can send sms using sms.ir', function () {
    $smsIr = Mockery::mock(SmsIr::class)->makePartial();
    $smsIr->shouldReceive('handle')->once();

    instance(SmsIr::class, $smsIr);

    Sms::use(SmsProvider::SmsIr)
        ->send('test message')
        ->to('09123456789');
});

it('can send sms using faraz sms', function () {
    $farazSms = Mockery::mock(FarazSms::class)->makePartial();
    $farazSms->shouldReceive('handle')->once();

    instance(FarazSms::class, $farazSms);

    Sms::use(SmsProvider::FarazSms)
        ->send('test message')
        ->to('09123456789');
});

it('sends a simple sms through the faraz sms api', function () {
    config()->set('sms.drivers.farazsms.from', '3000505');
    config()->set('sms.drivers.farazsms.api_key', 'test-api-key');

    Http::fake([
        'https://api.farazsms.com/*' => Http::response([
            'status' => 'success',
            'message' => '',
            'data' => [],
        ], 200),
    ]);

    Sms::use(SmsProvider::FarazSms)
        ->send('test message')
        ->to('09123456789');

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.farazsms.com/ws/v1/sms/simple'
            && $request->hasHeader('Api-Key', 'test-api-key')
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->hasHeader('Accept', 'application/json')
            && $request['text'] === 'test message'
            && $request['recipients'] === ['09123456789']
            && $request['line_number'] === '3000505'
            && $request['number_format'] === 'english';
    });
});

it('sends a pattern sms through the faraz sms api', function () {
    config()->set('sms.drivers.farazsms.from', '3000505');
    config()->set('sms.drivers.farazsms.api_key', 'test-api-key');

    Http::fake([
        'https://api.farazsms.com/*' => Http::response([
            'status' => 'success',
            'message' => '',
            'data' => [],
        ], 200),
    ]);

    Sms::use(SmsProvider::FarazSms)
        ->verify('09123456789', 'pattern-code', ['code' => '123456']);

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.farazsms.com/ws/v1/sms/pattern'
            && $request->hasHeader('Api-Key', 'test-api-key')
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->hasHeader('Accept', 'application/json')
            && $request['code'] === 'pattern-code'
            && (array) $request['attributes'] === ['code' => '123456']
            && $request['recipient'] === '09123456789'
            && $request['line_number'] === '3000505'
            && $request['number_format'] === 'english';
    });
});
