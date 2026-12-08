<?php

declare(strict_types=1);

namespace tests\www\Login;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rancoud\Application\ApplicationException;
use Rancoud\Crypt\Crypt;
use Rancoud\Crypt\CryptException;
use Rancoud\Database\DatabaseException;
use Rancoud\Environment\EnvironmentException;
use Rancoud\Router\RouterException;
use Rancoud\Session\Session;
use tests\Common;

/**
 * @internal
 */
class LoginWithRememberTest extends TestCase
{
    use Common;

    /**
     * @throws CryptException
     * @throws DatabaseException
     */
    public static function setUpBeforeClass(): void
    {
        static::setDatabaseEmptyStructure();

        // user generation
        $sql = <<<'SQL'
            INSERT INTO `users` (`id`, `username`, `password`, `slug`, `email`, `grade`, `created_at`, `remember_token`, `confirmed_sent_at`, `confirmed_at`, `last_login_at`)
                VALUES (:id, :username, :hash, :slug, :email, :grade, UTC_TIMESTAMP(), :remember_token, :confirmed_sent_at, :confirmed_at, :last_login_at);
        SQL;

        $userParams = [
            'id'                => 5,
            'username'          => 'user_5',
            'hash'              => Crypt::hash('qsdfghjklm'),
            'slug'              => 'user_5',
            'email'             => 'user_5@example.com',
            'grade'             => 'member',
            'remember_token'    => \hash('sha3-512', 'XDYtGT691XiPWiUZSUGCt21zWF7svbnEbmqjrxDmdP1Wqs3fkIEuSu98iwSJcddVH8shXtaznY5UNbZlF8Qbyp6m4vxbKlY7GWBLL8V9wAPd4xr0yHfnlZokaPMKfJY3nQkrgHq3xxUkARPe8NhxgaHPpWw8F99rtSn9Tpalf0QiKIwsOG9T0S7ssNUtOENB1lPal2jW4kuqdnAS7Jvy19bYeJasy7koLOyrCo6aqt6UfuSgLI6ClhNVsAtKkm0'),
            'confirmed_sent_at' => \gmdate('Y-m-d H:i:s'),
            'confirmed_at'      => \gmdate('Y-m-d H:i:s'),
            'last_login_at'     => \gmdate('Y-m-d H:i:s')
        ];
        static::$db->insert($sql, $userParams);
    }

    protected function tearDown(): void
    {
        if (Session::isReadOnly() === false) {
            Session::commit();
        }
    }

    public static function provideLoginGETLoginWithRememberDataCases(): iterable
    {
        yield 'error - no login because remember empty' => [
            'isSuccess'       => false,
            'lastLoginAt'     => \gmdate('Y-m-d H:i:s'),
            'rememberToken'   => '',
            'bodyContains'    => ['<a class="nav__user-button nav__user-button--left" href="#popin-login">Log in</a>'],
            'bodyNotContains' => ['<button class="nav__user-button-logout" type="submit">Logout</button>'],
        ];

        yield 'error - no login because remember invalid' => [
            'isSuccess'       => false,
            'lastLoginAt'     => \gmdate('Y-m-d H:i:s'),
            'rememberToken'   => 'poi',
            'bodyContains'    => ['<a class="nav__user-button nav__user-button--left" href="#popin-login">Log in</a>'],
            'bodyNotContains' => ['<button class="nav__user-button-logout" type="submit">Logout</button>'],
        ];

        yield 'error - no login because remember invalid encoding characters' => [
            'isSuccess'       => false,
            'lastLoginAt'     => \gmdate('Y-m-d H:i:s'),
            'rememberToken'   => \chr(99999999),
            'bodyContains'    => ['<a class="nav__user-button nav__user-button--left" href="#popin-login">Log in</a>'],
            'bodyNotContains' => ['<button class="nav__user-button-logout" type="submit">Logout</button>'],
        ];

        yield 'success login with remember' => [
            'isSuccess'       => true,
            'lastLoginAt'     => \gmdate('Y-m-d H:i:s'),
            'rememberToken'   => 'XDYtGT691XiPWiUZSUGCt21zWF7svbnEbmqjrxDmdP1Wqs3fkIEuSu98iwSJcddVH8shXtaznY5UNbZlF8Qbyp6m4vxbKlY7GWBLL8V9wAPd4xr0yHfnlZokaPMKfJY3nQkrgHq3xxUkARPe8NhxgaHPpWw8F99rtSn9Tpalf0QiKIwsOG9T0S7ssNUtOENB1lPal2jW4kuqdnAS7Jvy19bYeJasy7koLOyrCo6aqt6UfuSgLI6ClhNVsAtKkm0',
            'bodyContains'    => ['<button class="nav__user-button-logout" type="submit">Logout</button>'],
            'bodyNotContains' => ['<a class="nav__user-button nav__user-button--left" href="#popin-login">Log in</a>'],
        ];

        yield 'error - no login because last_login_at exceed 30 days' => [
            'isSuccess'       => false,
            'lastLoginAt'     => \gmdate('Y-m-d H:i:s', \strtotime('-31 days')),
            'rememberToken'   => 'XDYtGT691XiPWiUZSUGCt21zWF7svbnEbmqjrxDmdP1Wqs3fkIEuSu98iwSJcddVH8shXtaznY5UNbZlF8Qbyp6m4vxbKlY7GWBLL8V9wAPd4xr0yHfnlZokaPMKfJY3nQkrgHq3xxUkARPe8NhxgaHPpWw8F99rtSn9Tpalf0QiKIwsOG9T0S7ssNUtOENB1lPal2jW4kuqdnAS7Jvy19bYeJasy7koLOyrCo6aqt6UfuSgLI6ClhNVsAtKkm0',
            'bodyContains'    => ['<button class="nav__user-button-logout" type="submit">Logout</button>'],
            'bodyNotContains' => ['<a class="nav__user-button nav__user-button--left" href="#popin-login">Log in</a>'],
        ];

        yield 'error - no login because last_login_at is null' => [
            'isSuccess'       => false,
            'lastLoginAt'     => null,
            'rememberToken'   => 'XDYtGT691XiPWiUZSUGCt21zWF7svbnEbmqjrxDmdP1Wqs3fkIEuSu98iwSJcddVH8shXtaznY5UNbZlF8Qbyp6m4vxbKlY7GWBLL8V9wAPd4xr0yHfnlZokaPMKfJY3nQkrgHq3xxUkARPe8NhxgaHPpWw8F99rtSn9Tpalf0QiKIwsOG9T0S7ssNUtOENB1lPal2jW4kuqdnAS7Jvy19bYeJasy7koLOyrCo6aqt6UfuSgLI6ClhNVsAtKkm0',
            'bodyContains'    => ['<button class="nav__user-button-logout" type="submit">Logout</button>'],
            'bodyNotContains' => ['<a class="nav__user-button nav__user-button--left" href="#popin-login">Log in</a>'],
        ];
    }

    /**
     * @throws ApplicationException
     * @throws DatabaseException
     * @throws EnvironmentException
     * @throws RouterException
     */
    #[DataProvider('provideLoginGETLoginWithRememberDataCases')]
    public function testLoginGETLoginWithRemember(bool $isSuccess, ?string $lastLoginAt, string $rememberToken, array $bodyContains, array $bodyNotContains): void
    {
        static::$db->update('UPDATE users SET last_login_at = :last_login_at WHERE id = 5', ['last_login_at' => $lastLoginAt]);

        $userBefore = static::$db->selectRow('SELECT remember_token, last_login_at FROM users WHERE id = 5');

        $response = $this->getResponseFromApplication('GET', '/', [], [], ['remember_token' => $rememberToken]);
        if (!$isSuccess) {
            $this->doTestHasResponseWithStatusCode($response, 200);

            $userAfter = static::$db->selectRow('SELECT remember_token, last_login_at FROM users WHERE id = 5');

            static::assertSame($userBefore['remember_token'], $userAfter['remember_token']);
            static::assertSame($userBefore['last_login_at'], $userAfter['last_login_at']);
        } else {
            $this->doTestHasResponseWithStatusCode($response, 301);

            $userAfter = static::$db->selectRow('SELECT remember_token, last_login_at FROM users WHERE id = 5');

            static::assertNotSame($userBefore['remember_token'], $userAfter['remember_token']);
            static::assertNotSame($userBefore['last_login_at'], $userAfter['last_login_at']);

            static::assertNotNull($userAfter['remember_token']);
            static::assertNotNull($userAfter['last_login_at']);

            $response = $this->getResponseFromApplication('GET', '/', [], [], ['remember_token' => $rememberToken]);
            $this->doTestHasResponseWithStatusCode($response, 200);
        }

        foreach ($bodyContains as $inBody) {
            static::assertStringContainsString($inBody, (string) $response->getBody());
        }

        foreach ($bodyNotContains as $inNotBody) {
            static::assertStringNotContainsString($inNotBody, (string) $response->getBody());
        }
    }
}
