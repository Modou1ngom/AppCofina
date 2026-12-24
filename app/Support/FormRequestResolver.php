<?php

namespace App\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class FormRequestResolver
{
    /**
     * Valide via un Form Request après les contrôles d’accès du contrôleur,
     * afin de conserver l’ordre 403 puis 422.
     *
     * @param  class-string<FormRequest>  $formRequestClass
     * @return array<string, mixed>
     */
    public static function validated(Request $request, string $formRequestClass): array
    {
        /** @var FormRequest $formRequest */
        $formRequest = $formRequestClass::createFrom($request);
        $formRequest->setContainer(app());
        $formRequest->setRedirector(app('redirect'));
        $formRequest->setUserResolver($request->getUserResolver());
        $formRequest->setRouteResolver($request->getRouteResolver());
        $formRequest->validateResolved();

        $request->merge($formRequest->except(array_keys($request->allFiles())));

        return $formRequest->validated();
    }
}
