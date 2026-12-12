<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;
use PDOException;

final class SecurityController extends AppController
{
    private UserRepository $userRepository;

    public function __construct(?UserRepository $userRepository = null)
    {
        parent::__construct();
        $this->userRepository = $userRepository ?? new UserRepository();
    }

    public function login(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('login', [
            'pageTitle' => 'Logowanie do konta',
            'flashMessage' => $this->pullFlash('auth_success'),
        ]);
    }

    public function loginPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();

        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $user = ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ? $this->userRepository->findByEmail($email)
            : null;

        if ($user === null || $password === '' || !password_verify($password, $user->passwordHash())) {
            $this->render('login', [
                'pageTitle' => 'Logowanie do konta',
                'errors' => ['Invalid email or password.'],
                'old' => ['email' => $email],
                'flashMessage' => null,
            ]);
            return;
        }

        $this->ensureSession();
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => $user->id(),
            'name' => $user->username(),
            'email' => $user->email(),
            'role' => $user->role(),
            'logged_in_at' => time(),
        ];

        $this->redirect('/campaigns');
    }

    public function logoutPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->ensureSession();

        $_SESSION = [];

        $sessionName = session_name();
        if (ini_get('session.use_cookies') && is_string($sessionName)) {
            $params = session_get_cookie_params();
            setcookie($sessionName, '', [
                'expires' => time() - 42000,
                'path' => (string) $params['path'],
                'domain' => (string) $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }

        session_destroy();

        $this->redirect('/');
    }

    public function register(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('register', [
            'pageTitle' => 'Rejestracja konta',
        ]);
    }

    public function registerPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $errors = [];

        $usernameLength = mb_strlen($username);
        if ($usernameLength < 3 || $usernameLength > 50) {
            $errors[] = 'Username must be between 3 and 50 characters.';
        }

        if ($email === '' || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Please enter a valid email address (max 255 characters).';
        }

        if (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }

        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors === []) {
            if ($this->userRepository->findByUsername($username) !== null) {
                $errors[] = 'This username is already taken.';
            }

            if ($this->userRepository->findByEmail($email) !== null) {
                $errors[] = 'An account with this email already exists.';
            }
        }

        if ($errors !== []) {
            $this->render('register', [
                'pageTitle' => 'Rejestracja konta',
                'errors' => $errors,
                'old' => [
                    'username' => $username,
                    'email' => $email,
                ],
            ]);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $this->userRepository->create($username, $email, $passwordHash, 'dm');
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23505') {
                $this->render('register', [
                    'pageTitle' => 'Rejestracja konta',
                    'errors' => ['An account with this username or email already exists.'],
                    'old' => [
                        'username' => $username,
                        'email' => $email,
                    ],
                ]);
                return;
            }

            throw $exception;
        }

        $this->setFlash('auth_success', 'Account created. You can now sign in.');
        $this->redirect('/login');
    }

    public function forgotPassword(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('forgot-password', [
            'pageTitle' => 'Odzyskiwanie hasła',
        ]);
    }

    public function forgotPasswordPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();

        $email = trim((string) ($_POST['email'] ?? ''));
        $errors = [];

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($errors !== []) {
            $this->render('forgot-password', [
                'pageTitle' => 'Odzyskiwanie hasła',
                'errors' => $errors,
                'old' => ['email' => $email],
            ]);
            return;
        }

        $this->redirect('/reset-password');
    }

    public function resetPassword(): void
    {
        $this->redirectIfAuthenticated();

        $this->render('reset-password', [
            'pageTitle' => 'Ustawienie nowego hasła',
        ]);
    }

    public function resetPasswordPost(): void
    {
        if (!$this->verifyCsrfOrFail()) {
            return;
        }

        $this->redirectIfAuthenticated();

        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
        $errors = [];

        if (trim($password) === '') {
            $errors[] = 'Please enter a new password.';
        }

        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors !== []) {
            $this->render('reset-password', [
                'pageTitle' => 'Ustawienie nowego hasła',
                'errors' => $errors,
            ]);
            return;
        }

        $this->redirect('/login');
    }
}