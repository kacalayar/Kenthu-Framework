<?php

declare(strict_types=1);

namespace Kenthu\Core;

use Kenthu\Http\Request;
use Kenthu\Http\Response;
use Kenthu\Validation\ValidationException;
use Throwable;

/**
 * Converts uncaught exceptions into safe JSON or HTML responses.
 */
final class ExceptionHandler
{
    public function __construct(
        private readonly bool $debug = false,
        private readonly ?Logger $logger = null
    ) {
    }

    public function handle(Throwable $e, Request $request): Response
    {
        if ($e instanceof ValidationException) {
            return Response::json([
                'error' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }

        $status = ($e instanceof \RuntimeException && $e->getCode() >= 400 && $e->getCode() < 600)
            ? $e->getCode()
            : 500;

        if ($status >= 500) {
            $this->logger?->error($e->getMessage(), [
                'exception' => $e::class,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }

        if ($request->wantsJson()) {
            $payload = ['error' => $this->debug ? $e->getMessage() : ($status === 404 ? 'Not Found' : 'Internal Server Error')];
            if ($this->debug) {
                $payload['exception'] = $e::class;
                $payload['file'] = $e->getFile() . ':' . $e->getLine();
            }
            return Response::json($payload, $status);
        }

        $title = $status === 404 ? '404 Not Found' : '500 Server Error';
        $detail = $this->debug
            ? '<p>' . e($e->getMessage()) . '</p><pre>' . e($e->getTraceAsString()) . '</pre>'
            : '<p>Something went wrong.</p>';

        return Response::html("<!doctype html><html><body style='font-family:sans-serif;padding:2rem'><h1>{$title}</h1>{$detail}</body></html>", $status);
    }
}
