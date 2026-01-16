<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\AuthenticationException;
use Throwable;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Filament\Notifications\Notification;

class Handler extends ExceptionHandler
{
    protected $dontReport = [];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

//     public function render($request, Throwable $exception)
//     {
//         // Handle unauthenticated users
//         if ($exception instanceof AuthenticationException) {
//             return redirect()->guest(route('login'));
//         }

//         $status = 500;
//         $message = "Something went wrong on our side. Please try again later.";

//         if ($exception instanceof HttpException) {
//             $status = $exception->getStatusCode();
//         }

//         // Map HTTP status codes to custom messages
//         switch ($status) {
//             case 400: $message = "The request could not be processed. Please check your input."; break;
//             case 401: $message = "You are not authorized. Please log in again."; break;
//             case 403: $message = "You do not have permission to perform this action."; break;
//             case 404: $message = "The requested resource could not be found."; break;
//             case 405: $message = "This action is not supported."; break;
//             case 406: $message = "Requested format is not available."; break;
//             case 408: $message = "The request took too long. Please try again."; break;
//             case 415: $message = "The file or data format is not supported."; break;
//             case 429: $message = "Too many requests. Please wait and try again later."; break;
//             case 500: $message = "Something went wrong on our side. Please try again later."; break;
//             case 501: $message = "This feature is currently unavailable."; break;
//             case 502: $message = "Temporary issue. Please try again shortly."; break;
//             case 503: $message = "Service is temporarily unavailable. Please try again later."; break;
//             case 504: $message = "The server is taking too long to respond."; break;
//             case 507: $message = "Unable to process request due to system limitation."; break;
//         }

//         // Send Filament notifications for non-server errors (4xx)
//         if ($status && class_exists(Notification::class)) {
//             if ($request->wantsJson() || $request->header('X-Livewire')) {
//                 Notification::make()
//                     ->title('Error')
//                     ->body($message)
//                     ->danger()
//                     ->send();
//             }
//         }

// //         // Livewire / AJAX requests: return JSON
// //         if ($request->wantsJson() || $request->header('X-Livewire')) {
// //             return response()->json([
// //                 'status' => $status,
// //                 'message' => $message
// //             ], $status);
// //         }

//         // Web requests: render custom error page
//         return response()->view('errors.custom', [
//             'status' => $status,
//             'message' => $message
//         ], $status);
//     }
}
