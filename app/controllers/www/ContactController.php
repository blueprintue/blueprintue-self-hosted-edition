<?php

declare(strict_types=1);

namespace app\controllers\www;

use app\controllers\FormTrait;
use app\controllers\TemplateTrait;
use app\helpers\FormHelper;
use app\helpers\Helper;
use app\helpers\MailerHelper;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Rancoud\Application\Application;
use Rancoud\Session\Session;

class ContactController implements MiddlewareInterface
{
    use FormTrait;
    use TemplateTrait;

    protected const int MAX_NAME_LENGTH = 255;

    protected const int MAX_EMAIL_LENGTH = 254;

    protected const int MAX_MESSAGE_LENGTH = 10000;

    protected array $inputs = [
        'CSRF'     => 'form-contact-hidden-csrf',
        'name'     => 'form-contact-input-name',
        'email'    => 'form-contact-input-email',
        'message'  => 'form-contact-textarea-message'
    ];

    /**
     * @throws \Rancoud\Application\ApplicationException
     * @throws \Rancoud\Environment\EnvironmentException
     */
    protected function setTemplateProperties(array $data = []): void
    {
        $this->pageFile = 'contact';
        $this->currentPageForNavBar = 'contact';

        $this->url = Helper::getHostname() . Application::getRouter()->generateUrl('contact');

        $this->title = 'Contact us | ' . Application::getConfig()->get('SITE_BASE_TITLE', '');
        $this->description = 'Contact us';
    }

    /**
     * @throws \Exception
     * @throws \Rancoud\Application\ApplicationException
     * @throws \Rancoud\Environment\EnvironmentException
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $to = (string) Application::getConfig()->get('MAIL_CONTACT_TO');
        $posArobase = \mb_strpos($to, '@');
        if (!$posArobase || ($posArobase < 1 || $posArobase === \mb_strlen($to) - 1)) {
            $this->setTemplateProperties();

            $this->data += [$this->inputs['CSRF'] => Session::get('csrf')];

            $formContact = new FormHelper();
            $formContact->setErrorMessage('Error, could not use this form, "MAIL_CONTACT_TO" env variable is invalid.');
            $this->data += ['form-contact' => $formContact];

            return $this->sendPage();
        }

        if ($this->hasSentForm($request, 'POST', $this->inputs, 'error-form-contact')) {
            $cleanedParams = $this->treatFormContact($request);
            $this->doProcessContact($request, $cleanedParams);

            return $this->redirect(Application::getRouter()->generateUrl('contact'));
        }

        $this->setTemplateProperties();

        $this->data += [$this->inputs['CSRF'] => Session::get('csrf')];

        $formContact = new FormHelper();
        $formContact->setInputsValues(Session::getFlash('form-contact-values'));
        $formContact->setInputsErrors(Session::getFlash('form-contact-errors'));
        $formContact->setErrorMessage(Session::getFlash('error-form-contact'));
        $formContact->setSuccessMessage(Session::getFlash('success-form-contact'));
        $this->data += ['form-contact' => $formContact];

        return $this->sendPage();
    }

    /** @throws \Exception */
    protected function treatFormContact(ServerRequestInterface $request): ?array
    {
        $params = [];
        $htmlNames = \array_values($this->inputs);
        $rawParams = $request->getParsedBody();
        foreach ($rawParams as $key => $rawParam) {
            if (\in_array($key, $htmlNames, true)) {
                $params[$key] = \mb_trim($rawParam);
            }
        }

        $errors = [];
        $values = [];

        // name
        $values['name'] = $params[$this->inputs['name']];
        if ($values['name'] === '') {
            $errors['name'] = 'Name is required';
        } elseif (\mb_strlen($values['name']) > static::MAX_NAME_LENGTH) {
            $values['name'] = \mb_substr($values['name'], 0, static::MAX_NAME_LENGTH);
            $errors['name'] = 'Name is too long (maximum: 255 characters). It has been truncated.';
        }

        // email
        $values['email'] = $params[$this->inputs['email']];
        $posArobase = \mb_strpos($values['email'], '@');
        if ($values['email'] === '') {
            $errors['email'] = 'Email is required';
        } elseif (\mb_strlen($values['email']) > static::MAX_EMAIL_LENGTH) {
            $values['email'] = \mb_substr($values['email'], 0, static::MAX_EMAIL_LENGTH);
            $errors['email'] = 'Email is too long (maximum: 254 characters). It has been truncated.';
        } elseif (!$posArobase || ($posArobase < 1 || $posArobase === \mb_strlen($values['email']) - 1)) {
            $errors['email'] = 'Email is invalid';
        }

        // message
        $values['message'] = $params[$this->inputs['message']];
        if ($values['message'] === '') {
            $errors['message'] = 'Message is required';
        } elseif (\mb_strlen($values['message']) > static::MAX_MESSAGE_LENGTH) {
            $values['message'] = \mb_substr($values['message'], 0, static::MAX_MESSAGE_LENGTH);
            $errors['message'] = 'Message is too long (maximum: 10,000 characters). It has been truncated.';
        }

        if (\count($errors) > 0) {
            Session::setFlash('error-form-contact', 'Error, fields are invalid or required');
            Session::setFlash('form-contact-errors', $errors);
            Session::setFlash('form-contact-values', $values);
            Session::keepFlash(['error-form-contact', 'form-contact-errors', 'form-contact-values']);

            return null;
        }

        return $values;
    }

    /** @throws \Exception */
    protected function doProcessContact(ServerRequestInterface $request, ?array $params): void
    {
        if ($params === null) {
            return;
        }

        $ip = Helper::getIP($request);
        $rateLimitContactIPWindowSeconds = (int) Application::getConfig()->get('RATE_LIMIT_CONTACT_IP_WINDOW_SECONDS', 1800);
        $rateLimitContactIPMaxAttempts = (int) Application::getConfig()->get('RATE_LIMIT_CONTACT_IP_MAX_ATTEMPTS', 1);

        if (Helper::isAboveRateLimit($ip, 'post-contact', $rateLimitContactIPWindowSeconds, $rateLimitContactIPMaxAttempts)) {
            $this->setAndKeepInfos('error-form-contact', 'Error, could not send mail due to rate limit specific to your IP address.');

            return;
        }

        $rateLimitContactGlobalWindowSeconds = (int) Application::getConfig()->get('RATE_LIMIT_CONTACT_GLOBAL_WINDOW_SECONDS', 1800);
        $rateLimitContactGlobalMaxAttempts = (int) Application::getConfig()->get('RATE_LIMIT_CONTACT_GLOBAL_MAX_ATTEMPTS', 10);

        if (Helper::isAboveRateLimit('global', 'post-contact', $rateLimitContactGlobalWindowSeconds, $rateLimitContactGlobalMaxAttempts)) {
            $this->setAndKeepInfos('error-form-contact', 'Error, could not send mail due to rate limit specific to the website.');

            return;
        }

        $this->sendMail($params, $ip);
    }

    /** @throws \Exception */
    protected function sendMail(array $params, string $ip): void
    {
        $to = (string) Application::getConfig()->get('MAIL_CONTACT_TO');

        $subject = 'Contact From ' . Application::getConfig()->get('SITE_NAME', 'blueprintUE self-hosted edition');

        $emailMessage = 'Name: ' . $params['name'] . "\n";
        $emailMessage .= 'Email: ' . $params['email'] . "\n";
        $emailMessage .= 'Message: ' . $params['message'];

        // only use for phpunit
        if (\function_exists('\tests\isPHPUnit')) {
            if (\tests\www\Contact\ContactTest::mailForPHPUnit($to, $subject, $emailMessage)) {
                $this->setAndKeepInfos('success-form-contact', 'Message sent successfully');

                Helper::saveActionForRateLimit($ip, 'post-contact');
                Helper::saveActionForRateLimit('global', 'post-contact');
            } else {
                $this->setAndKeepInfos('error-form-contact', 'Error, could not sent message, try later');
            }

            return;
        }

        // @codeCoverageIgnoreStart
        /*
         * coverage is blocked by the function above
         */
        $mailer = new MailerHelper();
        $mailer->setTextEmail($subject, $emailMessage);

        if ($mailer->send($to)) {
            $this->setAndKeepInfos('success-form-contact', 'Message sent successfully');

            Helper::saveActionForRateLimit($ip, 'post-contact');
            Helper::saveActionForRateLimit('global', 'post-contact');
        } else {
            $this->setAndKeepInfos('error-form-contact', 'Error, could not sent message, try later');
        }
        // @codeCoverageIgnoreEnd
    }
}
