<?php

namespace App\Support;

use EduKSX\Core\Auth\StepUp;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Einschränken und Aufheben brauchen einen frischen zweiten Faktor (E84 b, h). */
final class StepUpCheck
{
    public static function assertFresh(Request $request): void
    {
        if (! StepUp::isFresh($request)) {
            throw ValidationException::withMessages(['session' => 'Melden Sie sich dafür neu mit dem zweiten Faktor an (höchstens 10 Minuten her).']);
        }
    }
}
