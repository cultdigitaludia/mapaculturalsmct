<?php

use MapasCulturais\i;
use MapasCulturais\App;

$app = App::i();

// Sobrescreve a view do MultipleLocalAuth, que publicava a configuração inteira
// no HTML, com os segredos. Aqui só vão os campos usados pela tela.
$configs = htmlspecialchars(json_encode($this->getPublicAuthConfig($config)), ENT_QUOTES, 'UTF-8');

if (trim($_GET['t'] ?? '')) {
    $this->jsObject['recoveryMode']['status'] = true;
    $this->jsObject['recoveryMode']['token'] = $_GET['t'];
}

if (!empty($forcePasswordChange)) {
    $this->jsObject['forcePasswordChangeMode'] = true;
    $this->jsObject['forcePasswordChangeEmail'] = $app->user->email;
}

$this->import('
    login
')
?>

<login config='<?= $configs; ?>' ></login>
