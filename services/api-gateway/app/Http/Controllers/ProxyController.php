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

        // The Repacking Logic
        if (str_contains($request->header('Content-Type'), 'multipart/form-data')) {
            $multipart = [];

            // Flatten text inputs
            $inputs = \Illuminate\Support\Arr::dot($request->input());
            foreach ($inputs as $key => $value) {
                $formKey = $key;
                if (str_contains($key, '.')) {
                    $parts = explode('.', $key);
                    $formKey = array_shift($parts);
                    foreach ($parts as $part) {
                        $formKey .= "[$part]";
                    }
                }
                $multipart[] = [
                    'name' => $formKey,
                    'contents' => (string) $value
                ];
            }

            // Flatten files
            $files = \Illuminate\Support\Arr::dot($request->allFiles());
            foreach ($files as $key => $file) {
                $formKey = $key;
                if (str_contains($key, '.')) {
                    $parts = explode('.', $key);
                    $formKey = array_shift($parts);
                    foreach ($parts as $part) {
                        $formKey .= "[$part]";
                    }
                }
                $multipart[] = [
                    'name' => $formKey,
                    'contents' => fopen($file->getRealPath(), 'r'),
                    'filename' => $file->getClientOriginalName(),
                ];
            }

            // INJECT RAW GUZZLE MULTIPART: This bypasses Laravel's broken attach() logic
            $pendingRequest->withOptions(['multipart' => $multipart]);

            $response = $pendingRequest->send($request->method(), $url, [
                'query' => $request->query(),
            ]);

        } else {
            // Safe to forward Content-Type ONLY for JSON/Raw payloads
            $pendingRequest->withHeaders(['Content-Type' => $request->header('Content-Type') ?? 'application/json']);

            $response = $pendingRequest->send($request->method(), $url, [
                'query' => $request->query(),
                'body' => $request->getContent(),
            ]);
        }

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
}
