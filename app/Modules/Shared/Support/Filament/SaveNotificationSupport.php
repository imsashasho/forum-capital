<?php

namespace App\Modules\Shared\Support\Filament;

use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

trait SaveNotificationSupport
{
    /**
     * Форми проєктів, новин і сторінок довгі — без цього кнопка «Зберегти»
     * лишається далеко внизу. Filament сам робить панель дій липкою, щойно
     * сторінка стає вдвічі довшою за екран.
     */
    public function areFormActionsSticky(): bool
    {
        return true;
    }

    /**
     * Мітка для render hook: Filament передає у scopes конкретний клас
     * сторінки, а не EditRecord, тож зачепитись за базовий клас не вийде.
     * За цим рядком AdminPanelProvider вішає плашку «Зберігаю…» — правити
     * треба в обох місцях. Константу трейту сюди не поставиш: PHP не дає
     * звертатись до неї ззовні.
     */
    public function getRenderHookScopes(): array
    {
        return [...parent::getRenderHookScopes(), 'admin.form-page'];
    }

    protected function sendSavedNotification(?string $title = null, ?string $body = null): void
    {
        $notification = Notification::make()
            ->success()
            ->title($title ?? __('admin.saved'));

        if (filled($body)) {
            $notification->body($body);
        }

        $notification->send();
    }

    protected function onValidationError(ValidationException $exception): void
    {
        Notification::make()
            ->danger()
            ->title(__('admin.not_saved'))
            ->body($this->firstValidationErrorMessage($exception))
            ->send();
    }

    protected function validationExceptionFromThrowable(Throwable $exception, string $field = 'translations'): ValidationException
    {
        return ValidationException::withMessages([
            $field => [$this->friendlyThrowableMessage($exception)],
        ]);
    }

    protected function firstValidationErrorMessage(ValidationException $exception): string
    {
        $message = collect($exception->errors())
            ->flatten()
            ->first();

        if (! is_string($message) || trim($message) === '') {
            return __('admin.error');
        }

        return $message;
    }

    protected function friendlyThrowableMessage(Throwable $exception): string
    {
        $message = trim($exception->getMessage());

        return $message !== '' ? $message : __('admin.error');
    }
}
