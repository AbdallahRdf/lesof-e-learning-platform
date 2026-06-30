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
            'x-user-email' => $request->header('x-user-email'),
            'x-user-first-name' => $request->header('x-user-first-name'),
            'x-user-last-name' => $request->header('x-user-last-name'),
            'Accept' => 'application/json',
            'Content-Type' => $request->header('Content-Type') ?? 'application/json'
        ];

        if ($includeSession) {
            $headersToForward['x-session-id'] = $request->header('x-session-id');
        }

        $pendingRequest = Http::withHeaders(array_filter($headersToForward))
            ->withOptions(['http_errors' => false]);

        if ($request->hasCookie('refresh_token') && str_contains($request->path(), 'refresh')) {
            $pendingRequest->withCookies(
                ['refresh_token' => $request->cookie('refresh_token')],
                parse_url($baseUrl, PHP_URL_HOST)
            );
        }

        $response = $pendingRequest->send($request->method(), $url, [
            'query' => $request->query(),
            'body' => $request->getContent(),
        ]);

        // Clean up
        $responseHeaders = $response->headers();
        unset($responseHeaders['Transfer-Encoding']);
        unset($responseHeaders['Content-Encoding']);

        return response($response->body(), $response->status())
            ->withHeaders($responseHeaders);
    }

    public function proxyToUser(Request $request)
    {
        return $this->forward($request, config('services.user-service.url'));
    }

    public function proxyToAuth(Request $request)
    {
        return $this->forward($request, config('services.auth-service.url'), true);
    }

    public function proxyToCourse(Request $request)
    {
        return $this->forward($request, config('services.course-service.url'));
    }

    public function proxyToContest(Request $request)
    {
        return $this->forward($request, config('services.contest-service.url'));
    }

    public function proxyToPayment(Request $request)
    {
        return $this->forward($request, config('services.payment-service.url'));
    }
}
