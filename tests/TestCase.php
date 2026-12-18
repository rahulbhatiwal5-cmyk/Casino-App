<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /**
     * Fail any test that would make a real HTTP call, so tests never send a real SMS.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    /**
     * Pretend the Renflair SMS API accepts every message.
     */
    protected function fakeSmsSent(): void
    {
        Http::fake(['sms.renflair.in/*' => Http::response(['status' => 'SUCCESS', 'message' => 'OTP sent'])]);
    }

    /**
     * The OTP in the last SMS sent through the faked Renflair API.
     */
    protected function lastTextedOtp(): string
    {
        /** @var Request $smsRequest */
        [$smsRequest] = Http::recorded()->last();
        parse_str((string) parse_url($smsRequest->url(), PHP_URL_QUERY), $query);

        return $query['OTP'];
    }

    /**
     * Fill in the sign-up form, then type the OTP that was texted.
     *
     * @param  array<string, string>  $registrationForm
     */
    protected function registerWithOtp(array $registrationForm): TestResponse
    {
        $this->fakeSmsSent();

        $this->post(route('register.store'), $registrationForm)->assertRedirect(route('register.otp'));

        return $this->post(route('register.otp.store'), ['otp' => $this->lastTextedOtp()]);
    }
}
