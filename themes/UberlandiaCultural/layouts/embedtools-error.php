<?php
/**
 * Página de erro das telas embutidas (/embedtools), sem cabeçalho nem rodapé.
 *
 * @var MapasCulturais\App $app
 */
use MapasCulturais\i;

$message = match ((int) ($this->data['code'] ?? 500)) {
    403 => i::__('Você não tem permissão para acessar este conteúdo.'),
    404 => i::__('Este conteúdo não está disponível.'),
    default => i::__('Não foi possível carregar este conteúdo.'),
};
?>
<!DOCTYPE html>
<html lang="<?= $app->getCurrentLCode() ?>" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title><?= $message ?></title>
</head>
<body style="font-family: sans-serif; padding: 1rem;">
    <p role="alert"><?= $message ?></p>
</body>
</html>
