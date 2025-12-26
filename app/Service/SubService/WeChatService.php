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

namespace App\Service\SubService;

use EasyWeChat\MiniApp\Application;
use Han\Utils\Service;
use Hyperf\Codec\Json;
use Hyperf\Config\Annotation\Value;
use Psr\Container\ContainerInterface;

class WeChatService extends Service
{
    #[Value(key: 'wechat')]
    protected array $configs = [];

    protected array $applications = [];

    public function __construct(ContainerInterface $container)
    {
        parent::__construct($container);

        foreach ($this->configs as $config) {
            $this->applications[$config['app_id']] = new Application($config);
        }
    }

    /**
     * @return array{openid: string}
     */
    public function login(string $code, string $appid): array
    {
        $application = $this->applications[$appid];
        $result = $application->getClient()->get('/sns/jscode2session', [
            'query' => [
                'appid' => $application->getAccount()->getAppId(),
                'secret' => $application->getAccount()->getSecret(),
                'js_code' => $code,
                'grant_type' => 'authorization_code',
            ],
        ]);

        return Json::decode($result->getContent());
    }
}
