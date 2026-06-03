<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class NormalizeApiInputKeys
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query->count() > 0) {
            $request->query->add($this->withSnakeAliases($request->query->all()));
        }

        $body = $request->isJson()
            ? $request->json()->all()
            : $request->request->all();

        if ($body !== []) {
            $request->merge($this->withSnakeAliases($body));
        }

        return $next($request);
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function withSnakeAliases(array $data): array
    {
        $normalized = $data;

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = $this->isList($value)
                    ? array_map(fn (mixed $item): mixed => is_array($item) ? $this->withSnakeAliases($item) : $item, $value)
                    : $this->withSnakeAliases($value);

                $normalized[$key] = $value;
            }

            if (is_string($key)) {
                $snakeKey = Str::snake($key);
                if (! array_key_exists($snakeKey, $normalized)) {
                    $normalized[$snakeKey] = $value;
                }
            }
        }

        return $normalized;
    }

    /**
     * @param  array<mixed>  $value
     */
    private function isList(array $value): bool
    {
        return array_keys($value) === range(0, count($value) - 1);
    }
}
