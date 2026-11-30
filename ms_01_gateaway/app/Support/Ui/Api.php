<?php

declare(strict_types=1);

namespace App\Support\Ui;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

/** Client for one service, as described in config/ui.php. */
final class Api
{
    public function __construct(private readonly Viewer $viewer, private readonly string $service) {}

    public function get(string $path, array $query = []): mixed
    {
        return $this->send('get', $path, array_filter($query, fn ($value) => $value !== null && $value !== ''));
    }

    public function post(string $path, array $data = []): mixed
    {
        return $this->send('post', $path, $data);
    }

    public function put(string $path, array $data = []): mixed
    {
        return $this->send('put', $path, $data);
    }

    public function patch(string $path, array $data = []): mixed
    {
        return $this->send('patch', $path, $data);
    }

    public function delete(string $path): mixed
    {
        return $this->send('delete', $path);
    }

    private function send(string $method, string $path, array $data = []): mixed
    {
        $url = $this->baseUrl().'/'.ltrim($path, '/');

        try {
            $request = $this->request();
            $response = $data === [] && $method !== 'get'
                ? $request->send(strtoupper($method), $url)
                : $request->{$method}($url, $data);
        } catch (ConnectionException) {
            throw new ApiError('Service tidak dapat dihubungi di '.$this->baseUrl().'.');
        }

        if (! $response->successful()) {
            throw new ApiError($this->message($response));
        }

        return $response->json();
    }

    private function request(): PendingRequest
    {
        $request = Http::timeout(10)->acceptJson();
        $config = config('ui.services.'.$this->service);

        if ($config['auth'] === 'jwt') {
            return $request->withToken(JWTAuth::fromUser($this->viewer->user()));
        }

        if ($config['auth'] === 'static') {
            $request->withToken((string) ($config['tokens'][$this->viewer->role()] ?? ''));
            if ($supplier = $this->viewer->claim('supplier_id')) {
                $request->withHeaders(['X-Supplier-Id' => $supplier]);
            }
        }

        return $request;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('gateway.services.'.$this->service.'.upstream'), '/')
            .config('ui.services.'.$this->service.'.base');
    }

    private function message(Response $response): string
    {
        $parts = array_filter(
            [$response->json('message'), $response->json('error')],
            fn ($part) => is_string($part) && $part !== '',
        );

        return $parts === [] ? 'Permintaan gagal (HTTP '.$response->status().').' : implode(' ', $parts);
    }
}
