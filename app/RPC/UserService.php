<?php

declare(strict_types=1);
/**
 * This file is part of Hyperf.
 *
 * @link     https://www.hyperf.io
 * @document https://hyperf.wiki
 * @contact  group@hyperf.io
 * @license  https://github.com/hyperf/hyperf/blob/master/LICENSE
 */

namespace App\RPC;

use App\Constant\ErrorCode;
use App\Exception\BusinessException;
use App\Service\Dao\UserDao;
use App\Service\SubService\WeChatService;
use Hyperf\Context\ApplicationContext;
use Hyperf\Di\Annotation\Inject;
use Hyperf\RpcMultiplex\Constant;
use Hyperf\RpcServer\Annotation\RpcService;
use Idempotent\Idempotent;
use Liyuchuan\PltCommon\Constant\OAuthType;
use Liyuchuan\PltCommon\RPC\User\UserInterface;

#[RpcService(name: UserInterface::NAME, server: 'rpc', protocol: Constant::PROTOCOL_DEFAULT)]
class UserService implements UserInterface
{
    #[Inject]
    protected Idempotent $idempotent;

    public function ping(): bool
    {
        return true;
    }

    public function firstByCode(string $code, string $appid, int|OAuthType $type = OAuthType::WECHAT_MINI_APP): array
    {
        if (is_int($type)) {
            $type = OAuthType::from($type);
        }

        $res = match ($type) {
            OAuthType::WECHAT_MINI_APP => ApplicationContext::getContainer()->get(WeChatService::class)->login($code, $appid)
        };

        if (empty($res['openid'])) {
            throw new BusinessException(ErrorCode::MP_CODE_INVALID);
        }

        $user = $this->idempotent->run('first-user-by-openid:' . $res['openid'], function () use ($appid, $res, $type) {
            return ApplicationContext::getContainer()->get(UserDao::class)->firstOrCreate($res['openid'], $appid, $type);
        });

        return [
            'id' => $user->id,
            'openid' => $res['openid'],
        ];
    }
}
