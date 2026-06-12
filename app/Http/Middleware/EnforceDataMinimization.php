<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceDataMinimization
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->has('patient_attributes')) {
            return $next($request);
        }

        $scope = (string) $request->input('minimization_scope', 'default');
        $allowed = config("privacy.allowed_fields.{$scope}", config('privacy.allowed_fields.default', []));

        $patientAttributes = (array) $request->input('patient_attributes', []);
        $minimized = array_intersect_key($patientAttributes, array_flip($allowed));

        $request->attributes->set('minimized_patient_attributes', $minimized);

        return $next($request);
    }
}
