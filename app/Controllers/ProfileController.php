<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\ProfileService;
use App\Services\Widgets\WidgetRegistry;

final class ProfileController
{
    private ProfileService $profileService;

    public function __construct(?ProfileService $profileService = null)
    {
        $this->profileService = $profileService ?? new ProfileService();
    }

    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $profileData = $this->profileService->getProfileData($userId);

        if ($profileData === null) {
            Session::destroy();
            Session::start();
            Session::flash('error', 'Tu cuenta ya no está disponible.');
            Response::redirect('/login');
            return;
        }

        $widgets = WidgetRegistry::collect('profile', $userId);
        $widgetCss = WidgetRegistry::collectCss('profile');

        View::render('profile/index', [
            'pageTitle' => 'Mi perfil',
            'user' => $profileData['user'],
            'stats' => $profileData['stats'],
            'levels' => ProfileService::ALLOWED_LEVELS,
            'widgets' => $widgets,
            'extraCss' => $widgetCss,
        ]);
    }

    public function updatePreferences(Request $request): void
    {
        $userId = (int) Session::userId();
        $displayName = (string) $request->input('display_name', '');
        $currentLevel = (string) $request->input('current_level', 'A1');

        $result = $this->profileService->updatePreferences($userId, $displayName, $currentLevel);
        if (!$result['ok']) {
            Session::flash('error', (string) ($result['error'] ?? 'No se pudieron guardar los cambios.'));
            Response::redirect('/profile');
            return;
        }

        Session::flash('success', 'Preferencias actualizadas correctamente.');
        Response::redirect('/profile');
    }

    public function updatePassword(Request $request): void
    {
        $userId = (int) Session::userId();
        $currentPassword = (string) $request->input('current_password', '');
        $newPassword = (string) $request->input('new_password', '');
        $confirmPassword = (string) $request->input('confirm_password', '');

        $result = $this->profileService->changePassword(
            $userId,
            $currentPassword,
            $newPassword,
            $confirmPassword
        );

        if (!$result['ok']) {
            Session::flash('error', (string) ($result['error'] ?? 'No se pudo actualizar la contraseña.'));
            Response::redirect('/profile');
            return;
        }

        Session::flash('success', 'Contraseña actualizada correctamente.');
        Response::redirect('/profile');
    }

    public function deleteAccount(Request $request): void
    {
        $userId = (int) Session::userId();
        $currentPassword = (string) $request->input('current_password', '');
        $confirmWord = (string) $request->input('confirm_word', '');

        $result = $this->profileService->deleteAccount($userId, $currentPassword, $confirmWord);
        if (!$result['ok']) {
            Session::flash('error', (string) ($result['error'] ?? 'No se pudo eliminar la cuenta.'));
            Response::redirect('/profile');
            return;
        }

        Session::start();
        Session::flash('info', 'Tu cuenta y todos tus datos han sido eliminados permanentemente.');
        Response::redirect('/');
    }
}
