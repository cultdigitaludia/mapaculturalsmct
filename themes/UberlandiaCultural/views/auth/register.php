<?php

use MapasCulturais\i;
use MapasCulturais\App;

$app = App::i();

// Sobrescreve a view do MultipleLocalAuth, que publicava a configuração inteira
// no HTML, com os segredos. Aqui só vão os campos usados pela tela.
$configs = htmlspecialchars(json_encode($this->getPublicAuthConfig($config)), ENT_QUOTES, 'UTF-8');

$this->import('
    create-account
    mc-breadcrumb
');

$this->breadcrumb = [
    ['label'=> i::__('Voltar'), 'url' => $app->createUrl('auth')],
];
?>

<mc-breadcrumb></mc-breadcrumb>

<create-account config='<?= $configs; ?>'></create-account>
