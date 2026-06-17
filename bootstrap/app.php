<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Illuminate\Http\Request;

use Illuminate\Auth\Access\AuthorizationException;
use \Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // $middleware->trustProxies(
        //     // at: ['10.1.5.0/24', '10.24.3.72'],
        //     // at: ['148.230.103.241'],
        //     // at: '0.0.0.0/0',
        //     at: '*',
        //     headers: Request::HEADER_X_FORWARDED_FOR |
        //         Request::HEADER_X_FORWARDED_HOST |
        //         Request::HEADER_X_FORWARDED_PORT |
        //         Request::HEADER_X_FORWARDED_PROTO |
        //         Request::HEADER_X_FORWARDED_AWS_ELB
        // );

        $middleware->alias([
            // Sanctum Ability
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,

            // Registering Middleware : Other Package
            // Maatwebsite Laravel Excel
            'Excel' => Maatwebsite\Excel\Facades\Excel::class,
            // Codedge Laravel FPDF
            'FPDF' => Codedge\Fpdf\Fpdf\Fpdf::class,
            // Intervention Laravel Image 
            'Image' => Intervention\Image\Laravel\Facades\Image::class,
            // Jenssegers Agent
            'Agent' => Jenssegers\Agent\Facades\Agent::class,
            // Google 2FA Laravel
            '2fa' => PragmaRX\Google2FALaravel\Middleware::class,
            '2fa_stateless' => PragmaRX\Google2FALaravel\MiddlewareStateless::class,

            // Registering Middleware : Custom
            'auth' => App\Http\Middleware\CustomAuthenticate::class, // Custom redirect route auth
            'web_visitor' => App\Http\Middleware\WebVisitor::class,
            'update_last_active' => App\Http\Middleware\LastActive::class,
            'active_user' => App\Http\Middleware\ActiveUser::class,
            'is_change_password' => App\Http\Middleware\IsChangePassword::class,
            'users' => App\Http\Middleware\CheckLevel::class, // Use this if using static level
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*'),
        );

        // 404
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($e->getPrevious() instanceof ModelNotFoundException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan !'
                ], 404);
            }
            return response()->json([
                'success' => false,
                'message' => 'Halaman / API Endpoint tidak ditemukan !'
            ], 404);
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            // 403
            if ($e->getStatusCode() === 403 && $request->is('storage/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden !'
                ], $e->getStatusCode() ?? 403);
            }
        });

        // 429
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            return response()->json([
                'success' => false,
                'message' => 'Jangan Nge-Spam Dong !',
            ], $e->getStatusCode() ?? 429);
        });

        // 403
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            return response()->json([
                'success' => false,
                'message' => 'Akses dilarang !',
            ], 403);
        });

        // 401
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated !',
            ], 401);
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan !'
            ], 404);
        });

        // Validation (Already handled)
        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json([
                'success' => false,
                'message' => 'Terdapat beberapa isian form yang tidak valid !',
                'errors'  => $e->errors(),
            ], 422);
        });

        // // Generic HTTP Exception
        // $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => $e->getMessage() ?: 'Terjadi kesalahan pada server',
        //     ], $e->getStatusCode());
        // });
    })->create();
