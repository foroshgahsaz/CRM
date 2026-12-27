<?php

namespace App\Services;

use App\Models\SystemErrorLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Throwable;

class SystemErrorLogger
{
    public const RETENTION_HOURS = 24;

    /**
     * @param  array<string, mixed>  $context
     */
    public function record(Throwable $throwable, array $context = [], string $source = 'exception', string $level = 'error'): void
    {
        $this->persist(
            $level,
            $source,
            $throwable->getMessage(),
            $throwable::class,
            $throwable->getFile(),
            $throwable->getLine(),
            array_merge($context, [
                'trace' => $this->trimTrace($throwable),
            ]),
        );
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function recordMessage(string $message, array $context = [], string $source = 'application', string $level = 'error'): void
    {
        $this->persist($level, $source, $message, null, null, null, $context);
    }

    public function pruneExpired(): int
    {
        return SystemErrorLog::query()
            ->where('created_at', '<', now()->subHours(self::RETENTION_HOURS))
            ->delete();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function persist(
        string $level,
        string $source,
        string $message,
        ?string $exceptionClass,
        ?string $file,
        ?int $line,
        array $context,
    ): void {
        try {
            $request = app()->bound('request') ? request() : null;

            SystemErrorLog::query()->create([
                'level' => $level,
                'source' => $source,
                'message' => Str::limit($message, 2000),
                'exception_class' => $exceptionClass,
                'file' => $file !== null ? Str::limit($file, 500) : null,
                'line' => $line,
                'url' => $request instanceof Request ? Str::limit($request->fullUrl(), 2048) : null,
                'http_method' => $request instanceof Request ? $request->method() : null,
                'user_id' => Auth::id(),
                'context' => $this->sanitizeContext($context),
            ]);
        } catch (Throwable) {
            // Never break the original request if persistence fails.
        }
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function sanitizeContext(array $context): array
    {
        unset($context['password'], $context['password_confirmation']);

        return $context;
    }

    private function trimTrace(Throwable $throwable): string
    {
        $trace = $throwable->getTraceAsString();

        return Str::limit($trace, 4000);
    }
}
