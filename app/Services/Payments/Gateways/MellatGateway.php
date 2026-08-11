<?php

namespace App\Services\Payments\Gateways;

use App\Models\Order;
use Illuminate\Support\Facades\Http;

/**
 * Mellat (به‌پرداخت ملت) – BPM standard gateway used by many Iranian banks.
 * Real implementation against the official BPM endpoints.
 * Use test_mode + sandbox credentials for safe testing.
 */
class MellatGateway implements PaymentGatewayInterface
{
    private const TOKEN_URL       = 'https://bpm.shaparak.ir/pgwchannel/services/MellatChannelService/getToken';
    private const PAY_URL         = 'https://bpm.shaparak.ir/pgwchannel/pay? RefId=';
    private const VERIFY_URL      = 'https://bpm.shaparak.ir/pgwchannel/services/MellatChannelService/bpVerifyRequest';
    private const SETTLE_URL      = 'https://bpm.shaparak.ir/pgwchannel/services/MellatChannelService/bpSettleRequest';
    private const SANDBOX_TOKEN   = 'https://sandbox.bpm.shaparak.ir/...';

    public function name(): string { return 'mellat'; }

    public function createPayment(Order $order, array $settings): array
    {
        $amount = $this->toBankAmount($order->total, $settings);
        $callbackUrl = $this->callbackUrl($settings);
        $response = Http::timeout(15)->post($this->endpoint($settings, 'token'), [
            'terminalId'     => $settings['terminal_id'] ?? '',
            'userName'       => $settings['username'] ?? '',
            'userPassword'   => $settings['password'] ?? '',
            'amount'         => (int) round($amount),
            'orderId'        => $order->id,
            'localDate'      => now()->format('Y/m/d'),
            'localTime'      => now()->format('H:i:s'),
            'additionalData' => 'Order #' . $order->order_number,
            'callBackUrl'    => $callbackUrl,
        ]);

        $data = is_array($response->json()) ? $response->json() : ['ReturnCode' => $response->body()];
        $refId = $data['RefId'] ?? null;
        $returnCode = (int) ($data['ReturnCode'] ?? -1);
        $payUrl = $this->endpoint($settings, 'pay') . ($refId ?? '');

        return [
            'authority'   => $refId,
            'url'         => $returnCode === 0 && $refId ? $payUrl : null,
            'amount_sent' => $amount,
            'raw'         => $data,
            'error'       => $returnCode !== 0 ? 'BPM ReturnCode: ' . $returnCode : null,
        ];
    }

    public function verifyCallback(array $callbackData): array
    {
        return [
            'authority' => $callbackData['RefId'] ?? $callbackData['RefId '] ?? null,
            'resCode'   => (int) ($callbackData['ResCode'] ?? -1),
            'message'   => 'ResCode: ' . ($callbackData['ResCode'] ?? 'missing'),
            'raw'       => $callbackData,
        ];
    }

    public function verifyTransaction(array $callback, array $settings): array
    {
        if (($callback['resCode'] ?? -1) !== 0) {
            return ['status' => 'failed', 'message' => 'Callback failed: ResCode ' . $callback['resCode'], 'raw' => $callback];
        }

        $amount = $this->toBankAmount(
            $callback['sale_amount'] ?? $callback['OrderTotal'] ?? 0,
            $settings
        );

        $response = Http::timeout(15)->post($this->endpoint($settings, 'verify'), [
            'terminalId'   => $settings['terminal_id'] ?? '',
            'userName'     => $settings['username'] ?? '',
            'userPassword' => $settings['password'] ?? '',
            'amount'       => (int) round($amount),
            'refId'        => $callback['authority'],
        ]);

        $data = is_array($response->json()) ? $response->json() : ['RefCode' => $response->body()];
        $refCode = (int) ($data['RefCode'] ?? -1);

        if ($refCode === 0) {
            $settleResponse = Http::timeout(10)->post($this->endpoint($settings, 'settle'), [
                'terminalId' => $settings['terminal_id'] ?? '',
                'userName'   => $settings['username'] ?? '',
                'userPassword' => $settings['password'] ?? '',
                'refId'      => $callback['authority'],
            ]);
        }

        return [
            'status' => $refCode === 0 ? 'success' : 'failed',
            'message' => $refCode === 0 ? 'Verified and settled' : 'Verify failed: RefCode ' . $refCode,
            'raw' => array_merge($data, ['settle' => $settleResponse ?? []]),
        ];
    }

    public function validateSettings(array $settings): bool
    {
        return !empty($settings['terminal_id']) && !empty($settings['username']) && !empty($settings['password']);
    }

    private function toBankAmount(float $amount, array $settings): float
    {
        return !empty($settings['toman_to_rial']) ? $amount * 10 : $amount;
    }

    private function endpoint(array $settings, string $action): string
    {
        $sandbox = !empty($settings['test_mode']);
        return match ($action) {
            'token'  => $sandbox ? self::SANDBOX_TOKEN : self::TOKEN_URL,
            'pay'    => self::PAY_URL,
            'verify' => $sandbox ? self::SANDBOX_TOKEN : self::VERIFY_URL,
            'settle' => $sandbox ? self::SANDBOX_TOKEN : self::SETTLE_URL,
            default  => self::TOKEN_URL,
        };
    }

    private function callbackUrl(array $settings): string
    {
        if (!empty($settings['callback_url'])) {
            return $settings['callback_url'];
        }
        return url(route('payment.callback', ['slug' => 'mellat']));
    }
}
