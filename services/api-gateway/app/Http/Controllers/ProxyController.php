<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ProxyController extends Controller
{
    public function proxyToUser(Request $request, $path = '')
    {
        return $this->forward($request, config('services.user-service.url'), $path);
    }

    public function proxyToAuth(Request $request, $path = '')
    {
        return $this->forward($request, config('services.auth-service.url'), $path);
    }

    private function forward(Request $request, $baseUrl, $path)
    {
        $url = "{$baseUrl}/{$request->path()}";

        $headers = $request->headers->all();
        unset($headers['host']);

        $headersToForward = [
            'x-user-id' => $request->header('x-user-id'),
            'x-user-role' => $request->header('x-user-role'),
            'x-session-id' => $request->header('x-session-id'),
            'Accept' => 'application/json',
            'Content-Type' => $request->header('Content-Type') ?? 'application/json',
        ];

        $response = Http::withHeaders(array_filter($headersToForward))
            ->send($request->method(), $url, [
                'query' => $request->query(),
                'body' => $request->getContent(),
            ]);

        return response($response->body(), $response->status())
            ->withHeaders($response->headers());
    }
}
