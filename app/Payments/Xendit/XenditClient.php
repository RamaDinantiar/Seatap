<?php

namespace App\Payments\Xendit;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Klien tipis untuk API Xendit yang dipakai Seatap: Invoice API v2 dan xenPlatform Accounts v2.
 * Autentikasi Basic dengan secret key sebagai username dan password kosong.
 *
 * @see https://developers.xendit.co/api-reference/#create-invoice
 * @see https://docs.xendit.co/xenplatform
 */
class XenditClient
{
    public function __construct(
        private string $secretKey,
        private string $baseUrl = 'https://api.xendit.co',
    ) {}

    public static function fromConfig(): self
    {
        return new self((string) config('services.xendit.secret_key'), (string) config('services.xendit.base_url', 'https://api.xendit.co'));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers  mis. for-user-id, with-split-rule
     * @return array<string, mixed>
     */
    public function createInvoice(array $body, array $headers = []): array
    {
        return $this->send('post', '/v2/invoices', $body, $headers);
    }

    /** @return array<string, mixed> */
    public function getInvoice(string $invoiceId, ?string $forUserId = null): array
    {
        return $this->send('get', '/v2/invoices/'.rawurlencode($invoiceId), [], $forUserId ? ['for-user-id' => $forUserId] : []);
    }

    /**
     * Buat sub-akun xenPlatform. MANAGED: pemilik menerima email undangan dari Xendit untuk verifikasi (KYC).
     *
     * @return array<string, mixed>
     */
    public function createAccount(string $email, string $businessName, string $type = 'MANAGED'): array
    {
        return $this->send('post', '/v2/accounts', [
            'email' => $email,
            'type' => $type,
            'public_profile' => ['business_name' => $businessName],
        ]);
    }

    /** @return array<string, mixed> */
    public function getAccount(string $accountId): array
    {
        return $this->send('get', '/v2/accounts/'.rawurlencode($accountId));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array $body = [], array $headers = []): array
    {
        try {
            $response = $this->request()->withHeaders($headers)->{$method}($path, $method === 'get' ? null : $body);
        } catch (ConnectionException $e) {
            throw new XenditException('Tidak dapat terhubung ke Xendit.', 0, null, $e);
        }

        /** @var Response $response */
        if ($response->failed()) {
            throw new XenditException(
                (string) ($response->json('message') ?? 'Permintaan ke Xendit gagal.'),
                $response->status(),
                $response->json('error_code'),
            );
        }

        return (array) $response->json();
    }

    private function request(): PendingRequest
    {
        if ($this->secretKey === '') {
            throw new XenditException('XENDIT_SECRET_KEY belum diisi.');
        }

        return Http::baseUrl($this->baseUrl)
            ->withBasicAuth($this->secretKey, '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20);
    }
}
