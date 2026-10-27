<?php

namespace App\Http\Middleware;

use App\Enums\ResponseCode;
use App\Services\Ingest\AckCode;
use App\Services\Ingest\SourceAuthenticator;
use App\Support\Result;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 来源鉴权（基线 §7.1 来源注册与鉴权）。
 *
 * 关键约束：
 *   - 来源只能由注册表识别，不接受入站载荷指定县域；
 *   - 来源的 county_id 是可信注册信息，随来源一起取出；
 *   - 鉴权失败只回报原因分类，不暴露密钥细节。
 */
class SourceAuth
{
    public function __construct(private readonly SourceAuthenticator $authenticator) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->bearer($request);
        if ($token === null) {
            return $this->fail('缺少来源凭据');
        }

        // 凭据与来源一一绑定：先用凭据定位来源，再看它是否可用
        $source = $this->authenticator->findByCredential($token);
        if ($source === null) {
            return $this->fail('来源凭据无效');
        }

        if (! $source->isUsable()) {
            return $this->fail('来源已停用');
        }

        // 交给后续处理器：来源身份以注册表为准，不被报文覆盖
        $request->attributes->set('source', $source);

        return $next($request);
    }

    private function bearer(Request $request): ?string
    {
        $header = (string) $request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }

        return null;
    }

    private function fail(string $message): Response
    {
        return Result::error(ResponseCode::UNAUTHORIZED, $message, [
            'ack' => AckCode::REJECTED,
            'error' => AckCode::KIND_AUTH,
            'message' => $message,
        ], 401);
    }
}
