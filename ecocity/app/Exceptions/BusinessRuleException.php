<?php

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Операция запрещена бизнес-правилом. Сервис бросает исключение с понятным текстом
 * (из lang/ru), ничего не изменив; пользователь возвращается назад с этим сообщением.
 */
class BusinessRuleException extends RuntimeException
{
    public function render(Request $request): RedirectResponse
    {
        return back()->withInput($request->except(['password', 'password_confirmation', 'current_password', '_token']))
            ->with('error', $this->getMessage());
    }
}
