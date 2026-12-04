<?php

declare(strict_types=1);

function editMailSettings(PDO $database, string $method): void
{
    $settings = getMailSettings($database);
    $providers = mailProviders();
    $fields = array_intersect_key($settings, array_flip(['provider', 'sender', 'recipient']));
    $errors = [];
    $message = $_SESSION['mail_test_error'] ?? '';
    unset($_SESSION['mail_test_error']);
    if ($method === 'POST' && postText('action') === 'test') {
        [$message] = mailEnabled($settings)
            ? sendSmtpMail($settings, $settings['recipient'], 'Проверка почты «Зерна»',
                'Это тестовое письмо из админ-панели кофейни «Зерна».', bin2hex(random_bytes(16)))
            : ['Сначала сохраните настройки почты.', false];
        if ($message === '') {
            $_SESSION['notice'] = 'SMTP-сервер принял тестовое письмо.';
        } else {
            $_SESSION['mail_test_error'] = $message;
        }
        redirect('/admin/mail');
    }
    if ($method === 'POST') {
        foreach (array_keys($fields) as $key) {
            $fields[$key] = postText($key);
        }
        $password = postText('smtp_password');
        if ($fields['provider'] === 'gmail') {
            $password = str_replace(' ', '', $password);
        }
        if (!isset($providers[$fields['provider']])) {
            $errors['provider'] = 'Выберите почтовый сервис.';
        }
        foreach (['sender' => 'отправителя', 'recipient' => 'сотрудников'] as $key => $label) {
            if (($fields['provider'] !== 'off' || $fields[$key] !== '') && !validMailAddress($fields[$key])) {
                $errors[$key] = "Проверьте адрес {$label}.";
            }
        }
        $keepSecret = $settings['provider'] === $fields['provider'] && $settings['sender'] === $fields['sender']
            && $settings['secret'] !== '';
        $usesPassword = in_array($fields['provider'], ['yandex', 'gmail'], true);
        if ($usesPassword && (strlen($password) > 128 || preg_match('/[\x00-\x1f\x7f]/', $password)
            || ($password === '' && !$keepSecret))) {
            $errors['smtp_password'] = 'Введите пароль приложения для этого ящика.';
        }
        $revision = filter_var($_POST['revision'] ?? '', FILTER_VALIDATE_INT);
        if ($revision !== $settings['revision']) {
            http_response_code(409);
            $message = 'Настройки уже изменились. Проверьте сохранённые значения и повторите действие.';
            $fields = array_intersect_key($settings, $fields);
            $errors = [];
        } elseif (!$errors) {
            $secret = $usesPassword ? ($password === '' ? $settings['secret'] : encryptMailPassword($password, $fields)) : '';
            if (saveMailSettings($database, $fields, $secret, $revision)) {
                $_SESSION['notice'] = 'Настройки почты сохранены.';
                redirect('/admin/mail');
            }
            $_SESSION['notice'] = 'Настройки уже изменились. Проверьте сохранённые значения и повторите действие.';
            redirect('/admin/mail');
        } else {
            http_response_code(422);
        }
    }
    showAdmin($database, 'mail', 'Настройка почты', [
        'section' => 'mail', 'fields' => $fields, 'providers' => $providers, 'errors' => $errors, 'message' => $message,
        'revision' => $settings['revision'], 'configured' => mailEnabled($settings), 'hasPassword' => $settings['secret'] !== '',
        'pendingCount' => pendingMailCount($database), 'lastFailure' => lastMailFailure($database),
        'failedCount' => failedMailCount($database), 'lastPermanentFailure' => lastPermanentMailFailure($database),
    ]);
}
