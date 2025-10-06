<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Validation errors → 422 JSON
        $this->renderable(function (ValidationException $e, $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Validation failed. Please check your input data.',
                'errors' => $e->errors(),
            ], 422);
        });

        // Authentication errors → 401 JSON
        $this->renderable(function (AuthenticationException $e, $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Authentication required. Please provide a valid token.',
                'error' => 'Unauthenticated',
                'code' => 'auth_required'
            ], 401);
        });

        // Model not found → 404 JSON
        $this->renderable(function (ModelNotFoundException $e, $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'The requested resource was not found.',
                'error' => 'Not Found'
            ], 404);
        });

        // Route not found → 404 JSON
        $this->renderable(function (NotFoundHttpException $e, $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'The requested endpoint was not found.',
                'error' => 'Endpoint Not Found'
            ], 404);
        });

        // Method not allowed → 405 JSON
        $this->renderable(function (MethodNotAllowedHttpException $e, $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'The HTTP method is not allowed for this endpoint.',
                'error' => 'Method Not Allowed'
            ], 405);
        });

        // JWT: token expired → 401 JSON
        $this->renderable(function (TokenExpiredException $e, $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Your session has expired. Please login again.',
                'error' => 'Token Expired',
                'code' => 'token_expired',
            ], 401);
        });

        // JWT: token invalid → 401 JSON
        $this->renderable(function (TokenInvalidException $e, $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid authentication token. Please login again.',
                'error' => 'Invalid Token',
                'code' => 'token_invalid',
            ], 401);
        });

        // JWT: generic issues (e.g., token absent) → 401 JSON
        $this->renderable(function (JWTException $e, $request) {
            if (!($request->expectsJson() || $request->is('api/*'))) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'Authentication token is missing or malformed. Please provide a valid token.',
                'error' => 'Token Error',
                'code' => 'token_error',
            ], 401);
        });
    }
}
