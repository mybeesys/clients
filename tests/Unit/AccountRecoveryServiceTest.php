<?php

use App\Mail\CompanyLoginCodesMail;
use App\Mail\PasswordResetLinksMail;
use App\Services\AccountRecoveryService;
use App\Services\CompanyAccountLookup;
use App\Support\AccountRecoveryToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

uses(Tests\TestCase::class);

beforeEach(function () {
    Cache::flush();
    Mail::fake();
    app()->setLocale('ar');
});

function recoveryService(?Collection $accounts = null): AccountRecoveryService
{
    $lookup = new class($accounts) extends CompanyAccountLookup
    {
        public function __construct(private ?Collection $accounts) {}

        public function findByEmail(string $email): Collection
        {
            if ($email !== 'owner@example.com') {
                return collect();
            }

            return $this->accounts ?? collect();
        }
    };

    return new AccountRecoveryService($lookup, new AccountRecoveryToken);
}

function sampleAccounts(): Collection
{
    return collect([
        [
            'company_id' => 2,
            'company_name' => 'مناحل الشمال',
            'login_code' => '222222',
            'holder_name' => 'علي',
        ],
        [
            'company_id' => 1,
            'company_name' => 'النحل الذهبي',
            'login_code' => '111111',
            'holder_name' => 'علي محمد',
        ],
    ]);
}

test('one email lists every company code when the person belongs to more than one', function () {
    $result = recoveryService(sampleAccounts())->sendCompanyCodes('owner@example.com');

    expect($result->matched)->toBeTrue()
        ->and($result->delivered)->toBeTrue();

    Mail::assertSent(CompanyLoginCodesMail::class, function (CompanyLoginCodesMail $mail): bool {
        $html = $mail->render();

        expect($mail->hasTo('owner@example.com'))->toBeTrue()
            ->and($mail->envelope()->subject)->toBe('أكواد شركاتك في My Bee')
            ->and($mail->holderName)->toBe('علي محمد')
            ->and($html)->toContain('مناحل الشمال')
            ->and($html)->toContain('النحل الذهبي')
            ->and($html)->toContain('111111')
            ->and($html)->toContain('222222')
            ->and($html)->toContain('حسابك مرتبط بأكثر من شركة');

        return true;
    });
});

test('a single company gets one clear code message', function () {
    $accounts = collect([
        [
            'company_id' => 7,
            'company_name' => 'النحل الذهبي',
            'login_code' => '184203',
            'holder_name' => 'سارة',
        ],
    ]);

    recoveryService($accounts)->sendCompanyCodes('owner@example.com');

    Mail::assertSent(CompanyLoginCodesMail::class, function (CompanyLoginCodesMail $mail): bool {
        expect($mail->envelope()->subject)->toBe('كود شركة النحل الذهبي')
            ->and($mail->render())->toContain('حسابك مرتبط بشركة واحدة')
            ->and($mail->render())->toContain('184203');

        return true;
    });
});

test('an unknown email receives nothing and the same public result', function () {
    $result = recoveryService(sampleAccounts())->sendCompanyCodes('missing@example.com');

    expect($result->matched)->toBeFalse()
        ->and($result->delivered)->toBeFalse();

    Mail::assertNothingSent();
});

test('password recovery sends a separate link and code for each company', function () {
    recoveryService(sampleAccounts())->sendPasswordResets('owner@example.com');

    Mail::assertSent(PasswordResetLinksMail::class, function (PasswordResetLinksMail $mail): bool {
        $html = $mail->render();

        expect($mail->envelope()->subject)->toBe('إعادة تعيين كلمة المرور لحساباتك')
            ->and($mail->accounts)->toHaveCount(2)
            ->and($html)->toContain('111111')
            ->and($html)->toContain('222222')
            ->and($html)->toContain('/login/reset-password/');

        foreach ($mail->accounts as $account) {
            expect($account['reset_url'])->toContain('/login/reset-password/');
            $token = basename(parse_url($account['reset_url'], PHP_URL_PATH));
            $payload = (new AccountRecoveryToken)->get($token);

            expect($payload)->not->toBeNull()
                ->and($payload['email'])->toBe('owner@example.com')
                ->and($payload['company_id'])->toBe($account['company_id']);
        }

        return true;
    });
});

test('a newer reset link replaces the previous one and can be used only once', function () {
    $tokens = new AccountRecoveryToken;
    $first = $tokens->issue('owner@example.com', 4);
    $second = $tokens->issue('owner@example.com', 4);

    expect($tokens->get($first))->toBeNull()
        ->and($tokens->get($second)['company_id'])->toBe(4);

    $tokens->forget($second);

    expect($tokens->get($second))->toBeNull();
});

test('an unknown reset token is rejected before any password change', function () {
    $result = recoveryService(sampleAccounts())->resetPassword(str_repeat('a', 64), 'new-password');

    expect($result->ok)->toBeFalse()
        ->and($result->invalid)->toBeTrue();
});
