<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * 토스페이먼츠 결제위젯 + 승인 API 공통 서비스
 * (쇼핑몰 / 편집기 주문서 공용)
 */
final class TossPaymentsService
{
    public function isConfigured(): bool
    {
        return $this->clientKey() !== '' && $this->secretKey() !== '';
    }

    public function isEnabled(): bool
    {
        $raw = strtolower(trim((string) env('TOSS_PAYMENTS_ENABLED', '1')));
        if (in_array($raw, ['0', 'false', 'off', 'no'], true)) {
            return false;
        }
        return $this->isConfigured();
    }

    public function clientKey(): string
    {
        return trim((string) env('TOSS_CLIENT_KEY', ''));
    }

    public function secretKey(): string
    {
        return trim((string) env('TOSS_SECRET_KEY', ''));
    }

    /** 결제창(API 개별 연동) 클라이언트 키. 위젯 키(gck)로는 결제창 SDK를 열 수 없다. */
    public function apiClientKey(): string
    {
        return trim((string) env('TOSS_API_CLIENT_KEY', ''));
    }

    public function apiSecretKey(): string
    {
        return trim((string) env('TOSS_API_SECRET_KEY', ''));
    }

    /**
     * 결제 어드민에 '직연동'으로 넣은 간편결제 중, 결제창(API 개별 연동)으로 여는 수단.
     * 네이버페이는 심사 통과 후 카카오페이·토스페이와 같이 연다.
     * @return list<string>
     */
    public function directEasyPays(): array
    {
        $raw = (string) env('TOSS_DIRECT_EASY_PAYS', 'KAKAOPAY,TOSSPAY,NAVERPAY');
        $list = array_values(array_filter(array_map(
            static fn (string $v): string => strtoupper(trim($v)),
            explode(',', $raw)
        )));
        return $this->apiClientKey() !== '' && $this->apiSecretKey() !== '' ? $list : [];
    }

    public function variantKey(): string
    {
        $key = trim((string) env('TOSS_VARIANT_KEY', 'DEFAULT'));
        if ($key === '' || strcasecmp($key, 'default') === 0) {
            return 'DEFAULT';
        }
        return $key;
    }

    public function agreementVariantKey(): string
    {
        $key = trim((string) env('TOSS_AGREEMENT_VARIANT_KEY', 'AGREEMENT'));
        return $key !== '' ? $key : 'AGREEMENT';
    }

    /**
     * 위젯에 노출되는 결제수단 안내(상점 대시보드 설정에 따라 실제 노출은 달라질 수 있음)
     * @return list<array{key:string,label:string,desc:string,group:string}>
     */
    public function availableMethods(): array
    {
        return [
            ['key' => 'card', 'label' => '신용·체크카드', 'desc' => '국내 주요 카드사', 'group' => '일반결제'],
            ['key' => 'transfer', 'label' => '계좌이체', 'desc' => '실시간 계좌이체', 'group' => '일반결제'],
            ['key' => 'virtualAccount', 'label' => '가상계좌', 'desc' => '입금 대기 후 자동 확인', 'group' => '일반결제'],
            ['key' => 'mobilePhone', 'label' => '휴대폰', 'desc' => '통신사 결제', 'group' => '일반결제'],
            ['key' => 'tosspay', 'label' => '토스페이', 'desc' => '토스 앱 간편결제', 'group' => '간편결제'],
            ['key' => 'kakaopay', 'label' => '카카오페이', 'desc' => '카카오톡 간편결제', 'group' => '간편결제'],
            ['key' => 'naverpay', 'label' => '네이버페이', 'desc' => '네이버 간편결제', 'group' => '간편결제'],
            ['key' => 'payco', 'label' => '페이코', 'desc' => 'PAYCO 간편결제', 'group' => '간편결제'],
            ['key' => 'samsungpay', 'label' => '삼성페이', 'desc' => '삼성 기기 간편결제', 'group' => '간편결제'],
            ['key' => 'applepay', 'label' => '애플페이', 'desc' => '지원 단말기·카드', 'group' => '간편결제'],
        ];
    }

    public function customerKey(?int $userId): string
    {
        if ($userId !== null && $userId > 0) {
            // 토스 규격: 10~50자. user_1 처럼 짧으면 INVALID_CUSTOMER_KEY가 난다.
            return 'labelup_user_' . $userId;
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (empty($_SESSION['toss_guest_key'])) {
            $_SESSION['toss_guest_key'] = 'guest_' . bin2hex(random_bytes(12));
        }
        return (string) $_SESSION['toss_guest_key'];
    }

    /**
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    public function buildWidgetPayload(array $order, string $source = 'shop'): array
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('토스페이먼츠 설정이 필요합니다. TOSS_CLIENT_KEY / TOSS_SECRET_KEY 를 확인해 주세요.');
        }

        $orderNo = (string) ($order['order_no'] ?? '');
        $amount = (int) ($order['total_amount'] ?? $order['total'] ?? 0);
        if ($orderNo === '' || $amount < 1) {
            throw new RuntimeException('결제할 주문 정보가 올바르지 않습니다.');
        }

        $orderName = trim((string) ($order['order_name'] ?? ''));
        if ($orderName === '') {
            $orderName = '라벨업 주문 ' . $orderNo;
        }

        $successQuery = http_build_query([
            'orderId' => $orderNo,
            'source' => $source,
        ]);
        $failQuery = http_build_query([
            'orderId' => $orderNo,
            'source' => $source,
        ]);

        return [
            'enabled' => true,
            'provider' => 'toss',
            'client_key' => $this->clientKey(),
            'api_client_key' => $this->apiClientKey(),
            'direct_easy_pays' => $this->directEasyPays(),
            'customer_key' => $this->customerKey(isset($order['user_id']) ? (int) $order['user_id'] : null),
            'variant_key' => $this->variantKey(),
            'agreement_variant_key' => $this->agreementVariantKey(),
            'order_id' => $orderNo,
            'order_name' => mb_substr($orderName, 0, 100),
            'amount' => $amount,
            'currency' => 'KRW',
            'customer_name' => (string) ($order['customer_name'] ?? ''),
            'customer_email' => (string) ($order['customer_email'] ?? ''),
            'customer_mobile_phone' => preg_replace('/\D+/', '', (string) ($order['customer_phone'] ?? '')) ?: null,
            'success_url' => absolute_url('shop/pay/success') . '?' . $successQuery,
            'fail_url' => absolute_url('shop/pay/fail') . '?' . $failQuery,
            'source' => $source,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * 위젯으로 연 결제는 위젯 시크릿(gsk), 결제창으로 연 직연동 간편결제는 API 시크릿(sk)으로만 승인된다.
     * $viaApi 는 결제창으로 열었다는 표시이고, 표시가 틀렸을 때를 위해 다른 키로 한 번 더 시도한다.
     * @return array<string, mixed>
     */
    public function confirmPayment(string $paymentKey, string $orderId, int $amount, bool $viaApi = false): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('토스페이먼츠 시크릿 키가 설정되지 않았습니다.');
        }
        $paymentKey = trim($paymentKey);
        $orderId = trim($orderId);
        if ($paymentKey === '' || $orderId === '' || $amount < 1) {
            throw new RuntimeException('결제 승인 파라미터가 올바르지 않습니다.');
        }

        $body = [
            'paymentKey' => $paymentKey,
            'orderId' => $orderId,
            'amount' => $amount,
        ];
        $keys = $viaApi
            ? [$this->apiSecretKey(), $this->secretKey()]
            : [$this->secretKey(), $this->apiSecretKey()];
        $keys = array_values(array_unique(array_filter($keys)));

        $first = null;
        foreach ($keys as $key) {
            try {
                return $this->request('POST', '/v1/payments/confirm', $body, $key);
            } catch (RuntimeException $e) {
                $first ??= $e;
            }
        }
        throw $first ?? new RuntimeException('결제 승인에 실패했습니다.');
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayment(string $paymentKey): array
    {
        $paymentKey = trim($paymentKey);
        if ($paymentKey === '') {
            throw new RuntimeException('paymentKey가 없습니다.');
        }
        return $this->requestWithFallback('GET', '/v1/payments/' . rawurlencode($paymentKey))['body'];
    }

    /**
     * 토스 결제를 조회한 뒤, 카드(카드로 승인된 간편결제 포함)이면 전액 취소한다.
     * 카드결제가 아니면 취소하지 않고 skipped 로 돌려준다.
     * 이미 취소된 결제는 추가 취소 없이 already 로 돌려준다.
     *
     * @return array{skipped:bool,already:bool,method:string,payment:array<string,mixed>}
     */
    public function cancelCardPayment(string $paymentKey, string $cancelReason = '관리자 주문 취소'): array
    {
        $paymentKey = trim($paymentKey);
        if ($paymentKey === '') {
            throw new RuntimeException('결제 키가 없어 토스 결제를 조회할 수 없습니다.');
        }

        $found = $this->requestWithFallback('GET', '/v1/payments/' . rawurlencode($paymentKey));
        $payment = $found['body'];
        $method = trim((string) ($payment['method'] ?? ''));
        if (!$this->isCardSettlement($payment)) {
            return [
                'skipped' => true,
                'already' => false,
                'method' => $method,
                'payment' => $payment,
            ];
        }

        $status = (string) ($payment['status'] ?? '');
        $balance = (int) ($payment['balanceAmount'] ?? 0);
        if ($status === 'CANCELED' || ($status === 'PARTIAL_CANCELED' && $balance <= 0)) {
            return [
                'skipped' => false,
                'already' => true,
                'method' => $method,
                'payment' => $payment,
            ];
        }
        if (!in_array($status, ['DONE', 'PARTIAL_CANCELED'], true)) {
            throw new RuntimeException('토스 결제 상태가 취소할 수 있는 상태가 아닙니다. (' . ($status !== '' ? $status : 'unknown') . ')');
        }

        $reason = trim($cancelReason);
        if ($reason === '') {
            $reason = '관리자 주문 취소';
        }
        $body = ['cancelReason' => mb_substr($reason, 0, 200)];
        $total = (int) ($payment['totalAmount'] ?? 0);
        if ($status === 'PARTIAL_CANCELED' && $balance > 0 && ($total <= 0 || $balance < $total)) {
            $body['cancelAmount'] = $balance;
        }

        try {
            $cancelled = $this->request(
                'POST',
                '/v1/payments/' . rawurlencode($paymentKey) . '/cancel',
                $body,
                $found['secret']
            );
        } catch (RuntimeException $e) {
            if ($this->isAlreadyCanceled($e)) {
                $payment['status'] = 'CANCELED';
                return [
                    'skipped' => false,
                    'already' => true,
                    'method' => $method,
                    'payment' => $payment,
                ];
            }
            throw $e;
        }

        return [
            'skipped' => false,
            'already' => false,
            'method' => trim((string) ($cancelled['method'] ?? $method)),
            'payment' => $cancelled,
        ];
    }

    /** @param array<string, mixed> $payment */
    private function isCardSettlement(array $payment): bool
    {
        $method = trim((string) ($payment['method'] ?? ''));
        if ($method === '카드' || str_contains($method, '카드')) {
            return true;
        }
        if ($method !== '간편결제') {
            return false;
        }
        $card = $payment['card'] ?? null;
        return is_array($card) && $card !== [];
    }

    private function isAlreadyCanceled(RuntimeException $e): bool
    {
        $msg = $e->getMessage();
        return str_contains($msg, 'ALREADY_CANCELED_PAYMENT')
            || str_contains($msg, 'ALREADY_REFUND_PAYMENT');
    }

    /**
     * 위젯 시크릿과 API 시크릿 중 결제에 맞는 키로 요청한다.
     *
     * @param array<string, mixed>|null $body
     * @return array{body:array<string,mixed>,secret:string}
     */
    private function requestWithFallback(string $method, string $path, ?array $body = null): array
    {
        $keys = array_values(array_unique(array_filter(
            [$this->secretKey(), $this->apiSecretKey()],
            static fn (string $key): bool => $key !== ''
        )));
        if ($keys === []) {
            throw new RuntimeException('토스페이먼츠 시크릿 키가 설정되지 않았습니다.');
        }

        $first = null;
        foreach ($keys as $key) {
            try {
                return [
                    'body' => $this->request($method, $path, $body, $key),
                    'secret' => $key,
                ];
            } catch (RuntimeException $e) {
                $first ??= $e;
                if (!$this->isSecretMismatch($e)) {
                    throw $e;
                }
            }
        }
        throw $first ?? new RuntimeException('토스페이먼츠 요청에 실패했습니다.');
    }

    private function isSecretMismatch(RuntimeException $e): bool
    {
        $msg = $e->getMessage();
        foreach (['UNAUTHORIZED_KEY', 'INVALID_API_KEY', 'FORBIDDEN_REQUEST', 'NOT_FOUND_PAYMENT', 'INCORRECT_BASIC_AUTH_FORMAT'] as $code) {
            if (str_contains($msg, $code)) {
                return true;
            }
        }
        return false;
    }

    public static function methodLabel(array $payment): string
    {
        $method = (string) ($payment['method'] ?? '');
        $easy = $payment['easyPay']['provider'] ?? null;
        if (is_string($easy) && $easy !== '') {
            return match (strtoupper($easy)) {
                'TOSSPAY', '토스페이' => '토스페이',
                'KAKAOPAY', '카카오페이' => '카카오페이',
                'NAVERPAY', '네이버페이' => '네이버페이',
                'PAYCO', '페이코' => '페이코',
                'SAMSUNGPAY', '삼성페이' => '삼성페이',
                'APPLEPAY', '애플페이' => '애플페이',
                default => $easy,
            };
        }
        return match ($method) {
            '카드' => '신용·체크카드',
            '계좌이체' => '계좌이체',
            '가상계좌' => '가상계좌',
            '휴대폰' => '휴대폰',
            '간편결제' => '간편결제',
            default => $method !== '' ? $method : '토스페이먼츠',
        };
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null, ?string $secretKey = null): array
    {
        $url = 'https://api.tosspayments.com' . $path;
        $headers = [
            'Authorization: Basic ' . base64_encode(($secretKey ?? $this->secretKey()) . ':'),
            'Content-Type: application/json',
        ];
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('결제 요청을 초기화하지 못했습니다.');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            throw new RuntimeException('토스페이먼츠 통신 오류: ' . $err);
        }
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            throw new RuntimeException('토스페이먼츠 응답을 해석하지 못했습니다.');
        }
        if ($status < 200 || $status >= 300) {
            $msg = (string) ($json['message'] ?? '결제 승인에 실패했습니다.');
            $code = (string) ($json['code'] ?? '');
            throw new RuntimeException($code !== '' ? "[{$code}] {$msg}" : $msg);
        }
        return $json;
    }
}
