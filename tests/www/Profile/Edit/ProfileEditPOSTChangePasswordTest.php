<?php

/* @noinspection PhpTooManyParametersInspection */

declare(strict_types=1);

namespace tests\www\Profile\Edit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rancoud\Application\ApplicationException;
use Rancoud\Crypt\Crypt;
use Rancoud\Database\DatabaseException;
use Rancoud\Environment\EnvironmentException;
use Rancoud\Router\RouterException;
use Rancoud\Session\Session;
use tests\Common;

/**
 * @internal
 */
class ProfileEditPOSTChangePasswordTest extends TestCase
{
    use Common;

    /**
     * @throws \Rancoud\Crypt\CryptException
     * @throws DatabaseException
     */
    public static function setUpBeforeClass(): void
    {
        static::setDatabaseEmptyStructure();

        // user generation
        $sql = <<<'SQL'
            INSERT INTO `users` (`id`, `username`, `password`, `slug`, `email`, `grade`, `created_at`, `avatar`, `remember_token`, `password_reset`, `password_reset_at`)
                VALUES (:id, :username, :hash, :slug, :email, :grade, UTC_TIMESTAMP(), :avatar, :remember_token, :password_reset, UTC_TIMESTAMP());
        SQL;

        $userParams = [
            'id'             => 189,
            'username'       => 'user_189',
            'hash'           => Crypt::hash('password_user_189'),
            'slug'           => 'user_189',
            'email'          => 'user_189@example.com',
            'grade'          => 'member',
            'avatar'         => null,
            'remember_token' => 'foo',
            'password_reset' => 'aze'
        ];
        static::$db->insert($sql, $userParams);

        $userParams = [
            'id'             => 195,
            'username'       => 'user_195',
            'hash'           => Crypt::hash('password_user_195'),
            'slug'           => 'user_195',
            'email'          => null,
            'grade'          => 'member',
            'avatar'         => 'formage.jpg',
            'remember_token' => 'bar',
            'password_reset' => 'rty'
        ];
        static::$db->insert($sql, $userParams);

        $userParams = [
            'id'             => 199,
            'username'       => 'user_199 <script>alert(1)</script>',
            'hash'           => Crypt::hash('password_user_199'),
            'slug'           => 'user_199',
            'email'          => 'user_199@example.com',
            'grade'          => 'member',
            'avatar'         => 'mem\"><script>alert(1)</script>fromage.jpg',
            'remember_token' => 'qwerty',
            'password_reset' => 'uio'
        ];
        static::$db->insert($sql, $userParams);

        static::$db->insert("replace into users (id, username, password, slug, email, created_at) values (2, 'anonymous', null, 'anonymous', 'anonymous@mail', utc_timestamp())");

        // user sessions
        $sql = <<<'SQL'
            REPLACE INTO `sessions` (`id`, `id_user`, `last_access`, `content`) VALUES
                ('session_id_1', 189, UTC_TIMESTAMP(), 'foo'),
                ('session_id_2', 199, UTC_TIMESTAMP(), 'foo'),
                ('session_id_3', 189, UTC_TIMESTAMP(), 'foo'),
                ('session_id_4', 195, UTC_TIMESTAMP(), 'foo'),
                ('session_id_5', 195, UTC_TIMESTAMP(), 'foo'),
                ('session_id_6', 199, UTC_TIMESTAMP(), 'foo'),
                ('session_id_7', 189, UTC_TIMESTAMP(), 'foo');
        SQL;

        static::$db->insert($sql);
    }

    protected function tearDown(): void
    {
        if (Session::isReadOnly() === false) {
            Session::commit();
        }
    }

    public static function provideProfileEditPOSTChangePasswordDataCases(): iterable
    {
        yield 'edit OK' => [
            'sqlQueries' => [
                "UPDATE users SET password = '" . Crypt::hash('password_user_189') . "', remember_token = 'foo', password_reset = 'aze', password_reset_at = UTC_TIMESTAMP() WHERE id = 189",
                <<<'SQL'
                REPLACE INTO `sessions` (`id`, `id_user`, `last_access`, `content`) VALUES
                    ('session_id_1', 189, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_2', 199, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_3', 189, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_4', 195, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_5', 195, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_6', 199, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_7', 189, UTC_TIMESTAMP(), 'foo');
                SQL
            ],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => true,
            'flashMessages'      => [
                'success' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">Your new password has been saved</div>'
                ],
                'error' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'edit OK - xss' => [
            'sqlQueries' => [
                "UPDATE users SET password = '" . Crypt::hash('password_user_189') . "', remember_token = 'foo', password_reset = 'aze', password_reset_at = UTC_TIMESTAMP() WHERE id = 189",
                <<<'SQL'
                REPLACE INTO `sessions` (`id`, `id_user`, `last_access`, `content`) VALUES
                    ('session_id_1', 189, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_2', 199, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_3', 189, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_4', 195, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_5', 195, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_6', 199, UTC_TIMESTAMP(), 'foo'),
                    ('session_id_7', 189, UTC_TIMESTAMP(), 'foo');
                SQL
            ],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'My_secret_password_01*<script>alert("facebook");</script>',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*<script>alert("facebook");</script>',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => true,
            'flashMessages'      => [
                'success' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">Your new password has been saved</div>'
                ],
                'error' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'csrf incorrect' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'incorrect_csrf',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => false,
            'hasRedirection'     => false,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'missing fields - no fields (password is null)' => [
            'sqlQueries' => [
                'UPDATE users SET password = NULL WHERE id = 189',
            ],
            'userID'               => 189,
            'params'               => [],
            'useCsrfFromSession'   => false,
            'hasRedirection'       => false,
            'isFormSuccess'        => false,
            'flashMessages'        => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'missing fields - no csrf' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => false,
            'hasRedirection'     => false,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'missing fields - no current_password' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => false,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error, missing fields</div>'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'missing fields - no new_password' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => false,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error, missing fields</div>'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'missing fields - no new_password_confirm' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'            => 'csrf_is_replaced',
                'form-change_password-input-current_password' => 'password_user_189',
                'form-change_password-input-new_password'     => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => false,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error, missing fields</div>'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'empty fields - current_password empty' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => ' ',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on current password</div>'
                ]
            ],
            'fieldsHasError'   => ['current_password'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'current_password' => 'Current password is required',
            ],
        ];

        yield 'empty fields - new_password empty' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => ' ',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password' => 'Password must be at least 10 characters in length',
            ],
        ];

        yield 'empty fields - new_password_confirm empty' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => ' ',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on confirm new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password_confirm'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password_confirm' => 'Password must be at least 10 characters in length',
            ],
        ];

        yield 'invalid fields - new_password incorrect length' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'aze',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password' => 'Password must be at least 10 characters in length',
            ],
        ];

        yield 'invalid fields - new_password incorrect format (miss lowercase)' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => '_*_123RTYY',
                'form-change_password-input-new_password_confirm' => '_*_123RTYY',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password' => 'Password must have 1 digit and 1 uppercase and 1 lowercase and 1 special characters',
            ],
        ];

        yield 'invalid fields - new_password incorrect format (miss uppercase)' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'aaze123_*_',
                'form-change_password-input-new_password_confirm' => 'aaze123_*_',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password' => 'Password must have 1 digit and 1 uppercase and 1 lowercase and 1 special characters',
            ],
        ];

        yield 'invalid fields - new_password incorrect format (miss digit)' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'aaze_*_RTY',
                'form-change_password-input-new_password_confirm' => 'aaze_*_RTY',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password' => 'Password must have 1 digit and 1 uppercase and 1 lowercase and 1 special characters',
            ],
        ];

        yield 'invalid fields - new_password incorrect format (miss special characters)' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'aaze123RTY',
                'form-change_password-input-new_password_confirm' => 'aaze123RTY',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password' => 'Password must have 1 digit and 1 uppercase and 1 lowercase and 1 special characters',
            ],
        ];

        yield 'invalid fields - new_password_confirm incorrect length' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => 'aze',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on confirm new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password_confirm'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password_confirm' => 'Password must be at least 10 characters in length',
            ],
        ];

        yield 'invalid fields - new_password and new_password_confirm incorrect length' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'aze',
                'form-change_password-input-new_password_confirm' => 'aze',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on new password, confirm new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password', 'new_password_confirm'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password'         => 'Password must be at least 10 characters in length',
                'new_password_confirm' => 'Password must be at least 10 characters in length',
            ],
        ];

        yield 'invalid fields - new_password and new_password_confirm are different' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'my_secret_pasword_01*',
                'form-change_password-input-new_password_confirm' => 'my_secret_pasword_02*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error(s) on confirm new password</div>'
                ]
            ],
            'fieldsHasError'   => ['new_password_confirm'],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [
                'new_password_confirm' => 'Confirm Password must be the same as Password',
            ],
        ];

        yield 'invalid encoding fields - current_password' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => \chr(99999999),
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => false,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'invalid encoding fields - new_password' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => \chr(99999999),
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => false,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'invalid encoding fields - new_password_confirm' => [
            'sqlQueries' => [],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password_user_189',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => \chr(99999999),
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => false,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];

        yield 'invalid current_password' => [
            'sqlQueries' => [
                "UPDATE users SET password = '" . Crypt::hash('password_user_189') . "', password_reset = 'aze', password_reset_at = UTC_TIMESTAMP() WHERE id = 189",
            ],
            'userID'     => 189,
            'params'     => [
                'form-change_password-hidden-csrf'                => 'csrf_is_replaced',
                'form-change_password-input-current_password'     => 'password',
                'form-change_password-input-new_password'         => 'My_secret_password_01*',
                'form-change_password-input-new_password_confirm' => 'My_secret_password_01*',
            ],
            'useCsrfFromSession' => true,
            'hasRedirection'     => true,
            'isFormSuccess'      => false,
            'flashMessages'      => [
                'success' => [
                    'has'     => false,
                    'message' => '<div class="block__info block__info--success" data-flash-success-for="form-change_password">'
                ],
                'error' => [
                    'has'     => true,
                    'message' => '<div class="block__info block__info--error" data-flash-error-for="form-change_password" role="alert">Error, invalid credentials</div>'
                ]
            ],
            'fieldsHasError'   => [],
            'fieldsHasValue'   => [],
            'fieldsLabelError' => [],
        ];
    }

    /**
     * @throws ApplicationException
     * @throws DatabaseException
     * @throws EnvironmentException
     * @throws RouterException
     */
    #[DataProvider('provideProfileEditPOSTChangePasswordDataCases')]
    public function testProfileEditPOSTChangePassword(array $sqlQueries, int $userID, array $params, bool $useCsrfFromSession, bool $hasRedirection, bool $isFormSuccess, array $flashMessages, array $fieldsHasError, array $fieldsHasValue, array $fieldsLabelError): void
    {
        static::setDatabase();

        foreach ($sqlQueries as $sqlQuery) {
            static::$db->exec($sqlQuery);
        }

        // set user session
        $sessionValues = [
            'set'    => ['userID' => $userID],
            'remove' => []
        ];

        // generate csrf
        $this->getResponseFromApplication('GET', '/', [], $sessionValues);

        // put csrf
        if ($useCsrfFromSession) {
            $params['form-change_password-hidden-csrf'] = $_SESSION['csrf'];
        }

        // user before
        $userBefore = static::$db->selectRow('SELECT * FROM users WHERE id = ' . $userID);

        // test response / redirection
        $response = $this->getResponseFromApplication('POST', '/profile/user_' . $userID . '/edit/', $params);

        if ($hasRedirection) {
            static::assertSame('/profile/user_' . $userID . '/edit/', $response->getHeaderLine('Location'));
            $this->doTestHasResponseWithStatusCode($response, 301);
            $response = $this->getResponseFromApplication('GET', $response->getHeaderLine('Location'));
            $this->doTestHasResponseWithStatusCode($response, 200);
        } else {
            $this->doTestHasResponseWithStatusCode($response, 200);
        }

        // user after
        $userAfter = static::$db->selectRow('SELECT * FROM users WHERE id = ' . $userID);

        if ($isFormSuccess) {
            static::assertNotSame($userBefore, $userAfter);
            static::assertNull($userAfter['remember_token']);
            static::assertNull($userAfter['password_reset']);
            static::assertNull($userAfter['password_reset_at']);
            static::assertTrue(Crypt::verify($params['form-change_password-input-new_password'], $userAfter['password']));
            static::assertSame(1, static::$db->count('SELECT COUNT(id) FROM sessions WHERE id_user = 189'));
            static::assertSame(0, static::$db->count("SELECT COUNT(id) FROM sessions WHERE id_user = 189 AND content = 'foo'"));
            static::assertSame(2, static::$db->count('SELECT COUNT(id) FROM sessions WHERE id_user = 195'));
            static::assertSame(2, static::$db->count("SELECT COUNT(id) FROM sessions WHERE id_user = 195 AND content = 'foo'"));
            static::assertSame(2, static::$db->count('SELECT COUNT(id) FROM sessions WHERE id_user = 199'));
            static::assertSame(2, static::$db->count("SELECT COUNT(id) FROM sessions WHERE id_user = 199 AND content = 'foo'"));
        } else {
            static::assertSame($userBefore, $userAfter);
        }

        // test flash error message
        if ($flashMessages['error']['has']) {
            $this->doTestHtmlBody($response, $flashMessages['error']['message']);
        } else {
            $this->doTestHtmlBodyNot($response, $flashMessages['error']['message']);
        }

        // test flash success message
        if ($flashMessages['success']['has']) {
            $this->doTestHtmlBody($response, $flashMessages['success']['message']);
        } else {
            $this->doTestHtmlBodyNot($response, $flashMessages['success']['message']);
        }

        if ($userAfter['password'] === null) {
            $this->doTestHtmlForm($response, '#form-change_password', '<h2 class="block__title block__title--form">Add <span class="block__title--emphasis">password</span></h2>');
        } else {
            $this->doTestHtmlForm($response, '#form-change_password', '<h2 class="block__title block__title--form">Change <span class="block__title--emphasis">password</span></h2>');
        }

        // test fields HTML
        $fields = ['current_password', 'new_password', 'new_password_confirm'];
        foreach ($fields as $field) {
            $hasError = \in_array($field, $fieldsHasError, true);
            $labelError = $fieldsLabelError[$field] ?? '';

            if ($field === 'current_password') {
                $this->doTestHtmlForm($response, '#form-change_password', $this->getHTMLFieldCurrentPassword($hasError, $labelError));
            }

            if ($field === 'new_password') {
                $this->doTestHtmlForm($response, '#form-change_password', $this->getHTMLFieldNewPassword($hasError, $labelError));
            }

            if ($field === 'new_password_confirm') {
                $this->doTestHtmlForm($response, '#form-change_password', $this->getHTMLFieldNewPasswordConfirm($hasError, $labelError));
            }
        }
    }

    protected function getHTMLFieldCurrentPassword(bool $hasError, string $labelError): string
    {
        if ($hasError) {
            return <<<HTML
<div class="form__element">
<label class="form__label" for="form-change_password-input-current_password" id="form-change_password-label-current_password">Current Password</label>
<div class="form__container form__container--error">
<input aria-invalid="false" aria-labelledby="form-change_password-label-current_password form-change_password-label-current_password-error" aria-required="true" class="form__input form__input--invisible form__input--error" data-form-error-required="Current Password is required" data-form-has-container data-form-rules="required" id="form-change_password-input-current_password" name="form-change_password-input-current_password" type="password"/>
<span class="form__feedback form__feedback--error"></span>
</div>
<label class="form__label form__label--error" for="form-change_password-input-current_password" id="form-change_password-label-current_password-error">{$labelError}</label>
</div>
HTML;
        }

        return <<<'HTML'
<div class="form__element">
<label class="form__label" for="form-change_password-input-current_password" id="form-change_password-label-current_password">Current Password</label>
<div class="form__container">
<input aria-invalid="false" aria-labelledby="form-change_password-label-current_password" aria-required="true" class="form__input form__input--invisible" data-form-error-required="Current Password is required" data-form-has-container data-form-rules="required" id="form-change_password-input-current_password" name="form-change_password-input-current_password" type="password"/>
<span class="form__feedback"></span>
</div>
</div>
HTML;
    }

    protected function getHTMLFieldNewPassword(bool $hasError, string $labelError): string
    {
        if ($hasError) {
            return <<<HTML
<div class="form__element">
<label class="form__label" for="form-change_password-input-new_password" id="form-change_password-label-new_password">New Password</label>
<div class="form__container form__container--error">
<input aria-describedby="form-change_password-span-new_password" aria-invalid="false" aria-labelledby="form-change_password-label-new_password form-change_password-label-new_password-error" aria-required="true" class="form__input form__input--invisible form__input--error" data-form-error-min="Password must be at least 10 characters in length" data-form-error-regex="Password must have 1 digit and 1 uppercase and 1 lowercase and 1 special characters" data-form-has-container data-form-rules="min:10|regex:^(?=.*\d)(?=.*[A-Z])(?=.*[a-z])(?=.*[^a-zA-Z0-9\s:])([^\s]){8,}$" id="form-change_password-input-new_password" name="form-change_password-input-new_password" type="password"/>
<span class="form__feedback form__feedback--error"></span>
</div>
<label class="form__label form__label--error" for="form-change_password-input-new_password" id="form-change_password-label-new_password-error">{$labelError}</label>
<span class="form__help" id="form-change_password-span-new_password">Minimum of 10 characters with 1 digit and 1 uppercase and 1 lowercase and 1 special characters</span>
</div>
HTML;
        }

        return <<<HTML
<div class="form__element">
<label class="form__label" for="form-change_password-input-new_password" id="form-change_password-label-new_password">New Password</label>
<div class="form__container">
<input aria-describedby="form-change_password-span-new_password" aria-invalid="false" aria-labelledby="form-change_password-label-new_password" aria-required="true" class="form__input form__input--invisible" data-form-error-min="Password must be at least 10 characters in length" data-form-error-regex="Password must have 1 digit and 1 uppercase and 1 lowercase and 1 special characters" data-form-has-container data-form-rules="min:10|regex:^(?=.*\d)(?=.*[A-Z])(?=.*[a-z])(?=.*[^a-zA-Z0-9\s:])([^\s]){8,}$" id="form-change_password-input-new_password" name="form-change_password-input-new_password" type="password"/>
<span class="form__feedback"></span>
</div>
<span class="form__help" id="form-change_password-span-new_password">Minimum of 10 characters with 1 digit and 1 uppercase and 1 lowercase and 1 special characters</span>
</div>
HTML;
    }

    protected function getHTMLFieldNewPasswordConfirm(bool $hasError, string $labelError): string
    {
        if ($hasError) {
            return <<<HTML
<div class="form__element">
<label class="form__label" for="form-change_password-input-new_password_confirm" id="form-change_password-label-new_password_confirm">Confirm New Password</label>
<div class="form__container form__container--error">
<input aria-invalid="false" aria-labelledby="form-change_password-label-new_password_confirm form-change_password-label-new_password_confirm-error" aria-required="true" class="form__input form__input--invisible form__input--error" data-form-error-equal_field="Confirm Password must be the same as Password" data-form-error-required="Confirm Password is required" data-form-has-container data-form-rules="required|equal_field:form-change_password-input-new_password" id="form-change_password-input-new_password_confirm" name="form-change_password-input-new_password_confirm" type="password"/>
<span class="form__feedback form__feedback--error"></span>
</div>
<label class="form__label form__label--error" for="form-change_password-input-new_password_confirm" id="form-change_password-label-new_password_confirm-error">{$labelError}</label>
</div>
HTML;
        }

        return <<<'HTML'
<div class="form__element">
<label class="form__label" for="form-change_password-input-new_password_confirm" id="form-change_password-label-new_password_confirm">Confirm New Password</label>
<div class="form__container">
<input aria-invalid="false" aria-labelledby="form-change_password-label-new_password_confirm" aria-required="true" class="form__input form__input--invisible" data-form-error-equal_field="Confirm Password must be the same as Password" data-form-error-required="Confirm Password is required" data-form-has-container data-form-rules="required|equal_field:form-change_password-input-new_password" id="form-change_password-input-new_password_confirm" name="form-change_password-input-new_password_confirm" type="password"/>
<span class="form__feedback"></span>
</div>
</div>
HTML;
    }
}
