<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ProxyController extends Controller
{
    private function forward(Request $request, $baseUrl, $includeSession = false)
    {
        $url = "{$baseUrl}/{$request->path()}";

        $headersToForward = [
            'x-forwarded-for' => $request->ip(),
            'x-forwarded-host' => $request->getHost(),
            'x-forwarded-proto' => $request->getScheme(),
            'user-agent' => $request->userAgent(),
            'x-user-id' => $request->header('x-user-id'),
            'x-user-role' => $request->header('x-user-role'),
            'Accept' => 'application/json',
            'Content-Type' => $request->header('Content-Type') ?? 'application/json',
        ];

        if ($includeSession) {
            $headersToForward['x-session-id'] = $request->header('x-session-id');

        }

        $response = Http::withHeaders(array_filter($headersToForward))
            ->send($request->method(), $url, [
                'query' => $request->query(),
                'body' => $request->getContent(),
            ]);

        return response($response->body(), $response->status())
            ->withHeaders($response->headers());
    }

    public function proxyToUser(Request $request)
    {
        return $this->forward($request, config('services.user-service.url'), true);
    }

    public function proxyToAuth(Request $request)
    {
        return $this->forward($request, config('services.auth-service.url'));
    }
}
