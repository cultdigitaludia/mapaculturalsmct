<?php

// Se a configuração de captcha não existir, significa que o captcha não foi implementado
if (!isset($app->config['captcha'])) {
    return;
}

if (!isset($app->_config['captcha']['providers'])) {
    throw new \Exception('Configuração de captcha inválida');
}

$provider = $app->_config['captcha']['provider'];
$captcha = $app->_config['captcha']['providers'][$provider];

// Importando a biblioteca do captcha
$app->view->enqueueScript('components', 'captcha', $captcha['url']);

$key = $captcha['key'];

// Diferente do original do núcleo, não enviamos o 'secret': o jsObject é impresso no HTML público.
// A validação no servidor (App::verifyCaptcha) lê o segredo direto da configuração.
$config = [
    'captcha' => [
        'provider' => $provider,
        'key' => $key
    ]
];

$this->jsObject['mcCaptchaConfig'] = $config;
