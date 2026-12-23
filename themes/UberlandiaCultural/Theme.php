<?php
namespace UberlandiaCultural;
use MapasCulturais\i;
use MapasCulturais\App;
use OpportunityWorkplan\Entities\Delivery;
use OpportunityWorkplan\Entities\Goal;
/**
 * @method void import(string $components) Importa lista de componentes Vue. * 
 */
class Theme extends \MapasCulturais\Themes\BaseV2\Theme
{
    /**
     * Metadados do usuário que nunca podem ir para o navegador: hash da senha e
     * tokens de recuperação, verificação e exclusão da conta (MultipleLocalAuth
     * e DeleteAccount). Nenhum componente do front-end usa esses campos.
     */
    const USER_SECRET_METADATA = [
        'localAuthenticationPassword',
        'recover_token',
        'recover_token_time',
        'tokenVerifyAccount',
        'deleteAccountToken',
    ];

    /**
     * Tipos de espaço da seção Turismo ("onde ir e o que usar como visitante").
     * A seção Espaços ("onde a cultura acontece") lista todos os demais tipos,
     * de modo que cada espaço aparece em uma única seção.
     */
    const TURISMO_SPACE_TYPES = [
        // Pontos turísticos e atrativos naturais
        1000, 1010,
        // Templos e espaços religiosos
        80, 81, 82, 83, 84, 85, 1003, 1004, 1005,
        // Patrimônio histórico (bens culturais de natureza material)
        200, 201, 202, 203, 204, 205, 206, 207,
        // Gastronomia, hospedagem e agências
        1001, 1018, 1019,
        // Compras
        1006, 1007, 1008,
        // Esporte e lazer
        1002, 1011, 1012,
        // Segurança pública
        1017,
    ];

    function getVersion() {
        return 2;
    }
    static function getThemeFolder()
    {
        return __DIR__;
    }
    function __construct(\MapasCulturais\AssetManager $asset_manager)
    {
        parent::__construct($asset_manager);
        $this->protectEmbeddedTools();
    }

    function _init()
    {
        $app = App::i();
        $this->bodyClasses[] = 'base-v2';
        $this->enqueueStyle('app-v2', 'main', 'css/theme-BaseV2.css');
        $this->assetManager->publishFolder('fonts');
        $this->enqueueScript('app-v2', 'accessibility', 'js/accessibility.js');
        $this->enqueueScript('app-v2', 'terms-navigation', 'js/terms-navigation.js');
        // Culturese Bot temporariamente desativado até a revisão do widget.
        $this->enqueueScript('app-v2', 'geolocalizacao', 'js/geolocalizacao.js');
        $this->enqueueScript('app-v2', 'vlibras', 'js/vlibras-widget.js');
        $this->enqueueScript('app-v2', 'panel-ordering', 'js/panel-ordering.js');
        $this->enqueueScript('app-v2', 'space-card-pills', 'js/space-card-pills.js');
        $this->enqueueScript('app-v2', 'opportunity-edit-tabs', 'js/opportunity-edit-tabs.js');
        $this->assetManager->publishFolder('img');

        // O MultipleLocalAuth troca a senha e o e-mail de qualquer conta por estas rotas
        // sem conferir login nem permissão. Só admin pode usá-las, e apenas sobre os
        // usuários que ele administra.
        $app->hook('POST(auth.<<adminchangeuserpassword|adminchangeuseremail>>):before', function () use ($app) {
            /** @var \MapasCulturais\Controllers\Auth $this */
            $this->requireAuthentication();

            $email = $app->request->post('email');
            $user = is_string($email) && $email !== '' ? $app->auth->getUserFromDB($email) : null;
            if (!$app->user->is('admin') || !$user || !$user->canUser('modify')) {
                $this->errorJson(['password' => [\MapasCulturais\i::__('Você não tem permissão para executar esta ação.')]], 403);
            }
        });

        // Configuração compartilhada dos mapas Leaflet (sensibilidade do zoom e
        // ícones padrão publicados pelo tema), carregada só em páginas com mapa.
        $app->hook('component(<<mc-map|subsite-config-map>>):before', function () {
            $this->enqueueScript('components', 'uberlandia-leaflet-config', 'js/leaflet-config.js', ['components-init']);
            $this->jsObject['config']['leafletIcons'] = [
                'iconUrl' => $this->asset('img/leaflet/marker-icon.png', false),
                'iconRetinaUrl' => $this->asset('img/leaflet/marker-icon-2x.png', false),
                'shadowUrl' => $this->asset('img/leaflet/marker-shadow.png', false),
            ];
        });

        // Troca o identificador da sessão ao autenticar, para que um PHPSESSID
        // conhecido antes do login não dê acesso à conta (fixação de sessão). Os
        // dados são preservados e a sessão antiga é apagada. Usa auth.login porque
        // auth.successful, no login por senha, só roda depois da resposta enviada.
        $renew_session = function () use ($app) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                return;
            }
            if (headers_sent() || !session_regenerate_id(true)) {
                $app->log->warning('Sessão não renovada na autenticação.');
            }
        };
        $app->hook('auth.login', function ($user = null) use ($renew_session) {
            if ($user) {
                $renew_session();
            }
        });
        // No retorno do Google, o Opauth grava a identidade na sessão antes do
        // auth.login: sem renovar aqui, a sessão antiga já estaria autenticada.
        $app->hook('<<GET|POST>>(auth.google):before', $renew_session);

        // Ao sair, o núcleo só remove as chaves de login. Aqui a sessão é apagada no
        // servidor e o cookie expira no navegador.
        $app->hook('auth.logout:after', function () {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                return;
            }
            if (!headers_sent()) {
                $cookie = session_get_cookie_params();
                unset($cookie['lifetime']);
                setcookie(session_name(), '', ['expires' => 1] + $cookie);
            }
            $_SESSION = [];
            session_destroy();
        });

        // Seções Turismo × Espaços: as listagens enviam "@secao" na consulta e a
        // API restringe os tipos. Se o usuário filtrou tipos, vale o filtro dele
        // (o filtro de cada seção só oferece os tipos da própria seção).
        $this->jsObject['config']['sectionSpaceTypes'] = ['turismo' => self::TURISMO_SPACE_TYPES];

        // As buscas de ocorrências ("Eventos acontecendo", mapa e listagem de
        // eventos) usam o cache de resultados do Doctrine por até
        // app.eventsCache.lifetime. Sem invalidação, um evento novo ou editado
        // some do período mais consultado ("próximos 30 dias") até o cache
        // expirar. O cache de resultados fica direto no adaptador do mscache,
        // por isso a limpeza é feita nele.
        $app->hook('entity(<<Event|EventOccurrence>>).<<save|remove>>:after', function () use ($app) {
            if ($app->config['app.useEventsCache'] ?? false) {
                $app->mscache->adapter->clear();
            }
        });

        $app->hook('API.<<*>>(space).params', function (&$params) {
            if (!isset($params['@secao'])) {
                return;
            }
            $secao = $params['@secao'];
            unset($params['@secao']);

            if (!empty($params['type']) || !in_array($secao, ['turismo', 'espacos'], true)) {
                return;
            }
            $types = implode(',', self::TURISMO_SPACE_TYPES);
            $params['type'] = $secao === 'turismo' ? "IN({$types})" : "!IN({$types})";
        });

        $this->protectOpenRoutes();

        $app->hook('search-spaces-initial-pseudo-query', function (&$initial_pseudo_query) {
            $initial_pseudo_query['@secao'] = 'espacos';
        });

        // Project::setStartsOn() zera a hora quando recebe texto, mas preserva um
        // DateTime. Converter antes mantém a hora informada no formulário.
        $app->hook('<<PATCH|PUT>>(project.single):data, POST(project.index):data', function (&$data) {
            $starts_on = $data['startsOn'] ?? null;
            if (is_string($starts_on) && ($timestamp = strtotime($starts_on)) !== false) {
                $data['startsOn'] = (new \DateTime())->setTimestamp($timestamp);
            }
        });

        $app->hook('component(mc-icon).iconset', function (&$iconset) {
            $iconset['panel-opportunities'] = 'material-symbols:campaign';
            $iconset['panel-registrations'] = 'material-symbols:assignment';
            $iconset['panel-evaluations'] = 'material-symbols:rate-review';
            $iconset['panel-validations'] = 'material-symbols:fact-check';
            $iconset['notification-bell'] = 'material-symbols:notifications-rounded';
        });

        $this->hideInternalTeam();

        // Espaços legados sem país selecionado usam a visualização internacional,
        // que oculta endereço e mapa de visitantes quando publicLocation é nulo.
        // O mapa só aparece com coordenadas definidas: (0,0) é "sem localização"
        // e mostraria um ponto no oceano.
        $app->hook('template(space.single.international-address-view):end', function () {
            ?>
            <template v-if="entity.publicLocation == null && !verifiedAdress() && entity.endereco && entity.location">
                <div class="international-address-view__title col-12">
                    <label><?= i::__('Endereço') ?></label>
                </div>
                <div class="col-12">
                    <p class="international-address-view__address">{{ entity.endereco }}</p>
                    <entity-map v-if="Number(entity.location.lat ?? entity.location.latitude) || Number(entity.location.lng ?? entity.location.longitude)" :entity="entity"></entity-map>
                </div>
            </template>
            <?php
        });

        $app->hook('entity(Space).validationErrors', function (&$errors) {
            if ($this->acessibilidade !== 'Sim') {
                return;
            }

            $physicalAccessibility = $this->acessibilidade_fisica;
            $physicalAccessibility = is_array($physicalAccessibility)
                ? $physicalAccessibility
                : ($physicalAccessibility ? [$physicalAccessibility] : []);

            $hasResource = false;
            $hasNoAccessibilityOption = false;
            foreach ($physicalAccessibility as $resource) {
                if (!is_string($resource) || trim($resource) === '') {
                    continue;
                }

                if ($resource === '@NA') {
                    $hasNoAccessibilityOption = true;
                } else {
                    $hasResource = true;
                }
            }

            if (!$hasResource || $hasNoAccessibilityOption) {
                $message = i::__('Selecione ao menos um recurso de acessibilidade física. A opção "Não possui" não é válida quando a acessibilidade é "Sim".');
                $errors['acessibilidade'][] = $message;
                $errors['acessibilidade_fisica'][] = $message;
            }
        });

        $app->hook('template(space.edit.mc-card-content-acessibilidade_fisica):begin', function () {
            ?>
            <p v-if="entity.acessibilidade === 'Sim'" class="field__description">
                <?= i::__('Obrigatório: selecione ao menos um recurso de acessibilidade física. "Não possui" não é válido com "Sim".') ?>
            </p>
            <?php
        });

        // O núcleo responde user/history e user/events sem exigir login (a chamada
        // a requireAuthentication() está comentada em Controllers\User), expondo o
        // histórico de ações e os eventos de qualquer pessoa. Aqui vale a mesma
        // permissão das rotas vizinhas (relateds*Control): "modify", ou seja, a
        // própria pessoa ou quem a administra. Usuário inexistente e sem permissão
        // dão a mesma resposta, para não revelar quais existem.
        $app->hook('GET(user.<<history|events>>):before', function () use ($app) {
            /** @var \MapasCulturais\Controllers\User $this */
            $this->requireAuthentication();

            $user_id = filter_var($this->getData['userId'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 2147483647],
            ]);
            $user = $user_id ? $app->repo('User')->find($user_id) : null;
            if (!$user || !$user->canUser('modify')) {
                $app->pass();
            }
        });

        $app->hook('panel.nav', function (&$navItems) {
            $iconsByRoute = [
                'panel/opportunities' => 'panel-opportunities',
                'panel/registrations' => 'panel-registrations',
                'panel/evaluations' => 'panel-evaluations',
                'panel/validations' => 'panel-validations',
            ];

            if (!isset($navItems['opportunities']['items'])) {
                return;
            }

            foreach ($navItems['opportunities']['items'] as &$item) {
                if (isset($iconsByRoute[$item['route']])) {
                    $item['icon'] = $iconsByRoute[$item['route']];
                }
            }
            unset($item);
        }, 100);

        // Adiciona a rota de turismo ao controller de search
        $app->hook('GET(search.turismo)', function() use ($app) {
            $initial_pseudo_query = ['@secao' => 'turismo'];
            $this->render('turismo', ['initial_pseudo_query' => $initial_pseudo_query]);
        });

        // Senha, tokens, bloqueio de login e vínculo com o provedor só mudam pelos fluxos
        // de autenticação, que gravam por código. As rotas de edição do usuário (POST usa
        // a mesma do PUT) ignoram esses campos; sem isso, uma sessão aberta basta para
        // trocar a senha sem informar a atual. Os setters não diferenciam maiúsculas.
        $app->hook('<<PATCH|PUT>>(user.single):data', function (&$data) {
            $protected = array_map('strtolower', [
                'localAuthenticationPassword',
                'recover_token',
                'recover_token_time',
                'tokenVerifyAccount',
                'deleteAccountToken',
                'accountIsActive',
                'loginAttemp',
                'timeBlockedloginAttemp',
                'forcePasswordChange',
                'pendingTrashRestoreConfirm',
                'authUid',
                'authProvider',
            ]);
            foreach (array_keys((array) $data) as $field) {
                if (in_array(strtolower((string) $field), $protected, true)) {
                    unset($data[$field]);
                }
            }
        });

        $app->hook('template(<<*>>.head):end', function () {
            echo '<style>
@font-face {
    font-family: "AvenirNext";
    src: url("/assets/fonts/AvenirNextLTPro-BoldCn.woff") format("woff");
    font-weight: bold;
}
.home-entities .card__left--content-title .title {
    font-family: "AvenirNext", sans-serif !important;
    font-size: 3rem !important;
    font-weight: bold !important;
    text-transform: uppercase !important;
}
.home-entities .card__right .button {
    font-size: 1.2rem !important;
    margin-top: 1rem !important;
}
.home-entities .card__right {
    display: flex !important;
    flex-direction: column !important;
    align-items: flex-start !important;
}
@media (max-width: 800px) {
    .home-entities__content--cards .card__left--img {
        aspect-ratio: 778 / 260;
        height: auto !important;
    }
    .home-entities__content--cards .card__left--img img {
        display: block;
        height: 100%;
        min-height: 0 !important;
    }
    .home-entities__content--cards .card__left--content {
        grid-template-columns: minmax(0, 52%) !important;
        justify-items: start !important;
        align-items: center !important;
        padding: 0 1.25rem !important;
    }
    .home-entities .card__left--content-title {
        max-width: 100%;
    }
    .home-entities .card__left--content-title .title {
        display: block;
        font-size: clamp(1.625rem, 8vw, 2.25rem) !important;
        line-height: 0.95 !important;
        overflow-wrap: normal;
    }
    .home-entities .card--opportunities .card__left--content-title .title {
        font-size: clamp(1.125rem, 5.4vw, 1.625rem) !important;
    }
    .home-entities .card--agents .card__left--content-title .title,
    .home-entities .card--projects .card__left--content-title .title {
        font-size: clamp(1.5rem, 7vw, 2rem) !important;
    }
}

.home-header { background: transparent !important; }
.home-header__content::before { background: none !important; }
.home-header__background .img > img { width: 100%; height: 100%; object-fit: cover; }
.home-header__content { min-height: 600px; }
.home-header__main { display: none !important; }
.main-footer__reg { background-color: #0055A5 !important; }
/* Abaixo de 1683px, os 600px de altura cortariam as laterais da capa (1745x622). */
@media (min-width: 768.02px) and (max-width: 1683px) {
    .home-header__content {
        aspect-ratio: 1745 / 622;
        min-height: 0 !important;
        padding: 0 !important;
    }
    .home-header__background .img { min-width: 0 !important; }
}
@media (max-width: 768px) {
    .home-header__content {
        aspect-ratio: 1070 / 1338;
        min-height: auto !important;
        padding: 0 !important;
    }
    .home-header__background {
        background-image: url("/assets/img/capa_vertical.png") !important;
        background-size: calc(100% + 2px) 100% !important;
        background-position: center top !important;
        background-repeat: no-repeat !important;
    }
    .home-header__background .img > img {
        display: none !important;
    }
}
</style>';
        });
        $app->hook('view.render(<<*>>):before', function() use($app) {
            $this->addDocumentMetas();
        });

        $this->hideUserSecrets();
    }

    /**
     * Retira senha e tokens de tudo o que sai para o navegador.
     */
    protected function hideUserSecrets(): void {
        $app = App::i();

        // O núcleo envia todos os metadados do usuário ao navegador, sem filtrar
        // senha e tokens. São três caminhos: $MAPAS.user (jsonSerialize),
        // $MAPAS.requestedEntity nas páginas de usuário e a API de usuários.
        // O filtro fica nas saídas, e não no ApiQuery, porque a recuperação de
        // senha lê recover_token_time por ele.
        $secret_metadata = array_flip(self::USER_SECRET_METADATA);
        $app->hook('entity(User).jsonSerialize', function (&$result) use ($secret_metadata) {
            $result = array_diff_key($result, $secret_metadata);
        });
        $app->hook('view.requestedEntity(User).result', function (&$result) use ($secret_metadata) {
            $result = array_diff_key($result, $secret_metadata);
        });
        $app->hook('API.<<find|findOne>>(user).result', function ($api_params, &$result) use ($secret_metadata) {
            if (!is_array($result)) {
                return;
            }
            // findOne devolve um usuário; find devolve uma lista deles
            $result = array_is_list($result)
                ? array_map(fn ($user) => is_array($user) ? array_diff_key($user, $secret_metadata) : $user, $result)
                : array_diff_key($result, $secret_metadata);
        });
    }

    /**
     * Nas telas embutidas (/embedtools) o núcleo troca o tema pelo BaseV1 antes de
     * chamar register() e _init(), que então não rodam neste tema. As proteções que
     * valem para elas são registradas aqui, a partir do construtor.
     */
    protected function protectEmbeddedTools(): void {
        // Mesma condição usada pelo núcleo (BaseV1EmbedTools\Module)
        if (strpos($_SERVER['REQUEST_URI'] ?? '/', '/embedtools') !== 0) {
            return;
        }
        $app = App::i();

        $this->hideUserSecrets();
        $this->hideInternalTeam();

        // O layout padrão usa componentes que o BaseV1 não tem: a página de erro
        // quebrava, e todo 403 ou 404 destas telas virava 500.
        $app->hook('view.render(site/error-<<403|404|500>>):before', function () {
            $this->controller->layout = 'embedtools-error';
        });

        // Telas do suporte: o núcleo consulta se a pessoa é do suporte, mas ignora a
        // resposta. Mesma regra da rota support.list.
        $app->hook('GET(embedtools.<<sopportlist|supporteditview>>):before', function () use ($app) {
            $this->requireAuthentication();
            if ($this->action === 'supporteditview') {
                $this->entityClassName = \MapasCulturais\Entities\Registration::class;
            }
            if (!$entity = $this->requestedEntity) {
                $app->pass();
            }
            $opportunity = $entity instanceof \MapasCulturais\Entities\Registration ? $entity->opportunity : $entity;
            if (!$opportunity->isSupportUser($app->user)) {
                $opportunity->checkPermission('@control');
            }
        });

        // Lista de avaliações: o núcleo quebra se a oportunidade ou o avaliador não
        // existir ou se a fase não tiver avaliação configurada.
        $app->hook('GET(embedtools.evaluationlist):before', function () use ($app) {
            $this->requireAuthentication();
            $opportunity = $this->requestedEntity;
            $user_id = $this->data['user'] ?? null;
            if (!$opportunity || !$opportunity->evaluationMethodConfiguration) {
                $app->pass();
            }
            if ($user_id && $user_id !== 'all' && $user_id != $app->user->id) {
                $opportunity->checkPermission('@control');
                if (!$app->repo('User')->find((int) $user_id)) {
                    $app->pass();
                }
            }
        });
    }

    function register()
    {
        $app = App::i();

        // O núcleo apaga as letras do CNPJ alfanumérico ao gravar, ler e validar
        $app->hook('app.register:after', function () {
            foreach ([1, 2] as $type) {
                $definitions = $this->getRegisteredMetadata(\MapasCulturais\Entities\Agent::class, $type);
                foreach (['documento', 'cnpj'] as $key) {
                    if ($definition = $definitions[$key] ?? null) {
                        Theme::keepAlphanumericCnpj($definition);
                    }
                }
            }
        });

        // Registra a taxonomia Status do Espaço Turístico
        $app->registerTaxonomy(
            'MapasCulturais\Entities\Space',
            new \MapasCulturais\Definitions\Taxonomy(
                100,
                'status_turismo',
                'Status do Espaço',
                ['Espaços Oficiais', 'Espaços Cadastrados'],
                false,
                ['MapasCulturais\Entities\Space']
            )
        );
    }

    /**
     * Formata o CNPJ que contém letras. Retorna null para qualquer outro valor.
     */
    static function formatAlphanumericCnpj($value): ?string {
        $cnpj = is_string($value) ? strtoupper(preg_replace('/[^A-Z0-9]/i', '', $value)) : '';
        if (!preg_match('/^(?=.*[A-Z])[A-Z0-9]{12}[0-9]{2}$/', $cnpj)) {
            return null;
        }
        return preg_replace('/^(.{2})(.{3})(.{3})(.{4})(.{2})$/', '$1.$2.$3/$4-$5', $cnpj);
    }

    /**
     * Confere os dígitos verificadores (módulo 11) do CNPJ numérico ou alfanumérico.
     */
    static function isValidCnpj($value): bool {
        $cnpj = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $value));
        if (!preg_match('/^[A-Z0-9]{12}[0-9]{2}$/', $cnpj) || preg_match('/^(.)\1{13}$/', $cnpj)) {
            return false;
        }
        foreach ([12, 13] as $length) {
            $sum = 0;
            for ($i = 0; $i < $length; $i++) {
                $sum += (ord($cnpj[$i]) - 48) * (($length - 1 - $i) % 8 + 2);
            }
            if ((int) $cnpj[$length] !== ($sum % 11 < 2 ? 0 : 11 - $sum % 11)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Preserva o CNPJ com letras num campo de documento. Os demais valores seguem
     * o tratamento do núcleo.
     */
    static function keepAlphanumericCnpj(\MapasCulturais\Definitions\Metadata $definition): void {
        foreach (['serialize', 'unserialize'] as $method) {
            $original = $definition->$method;
            if (!is_callable($original)) {
                continue;
            }
            $definition->$method = function ($value, $entity = null, $def = null) use ($original) {
                // Chamado sempre: também sincroniza documento, cpf e cnpj
                $result = $original($value, $entity, $def);
                return Theme::formatAlphanumericCnpj($value) ?? $result;
            };
        }
        if ($message = $definition->_validations['v::cnpj()'] ?? null) {
            unset($definition->_validations['v::cnpj()']);
            $definition->_validations['\\UberlandiaCultural\\Theme::isValidCnpj($value)'] = $message;
        }
    }

    /**
     * Exige permissão em rotas que o núcleo executa sem verificar quem pede.
     *
     * Cada rota passa a cobrar a permissão que o próprio núcleo usa para o mesmo
     * dado em rotas vizinhas, então gestores (inclusive delegados), avaliadores e
     * donos continuam com o acesso que já tinham nas telas.
     */
    protected function protectOpenRoutes(): void {
        $app = App::i();

        // Registro inexistente ou id inválido responde 404
        $find = function (string $entity, $id) use ($app) {
            $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
            $entity = $id ? $app->repo($entity)->find($id) : null;
            if (!$entity) {
                $app->pass();
            }
            return $entity;
        };

        // Barra visitante e quem não tem a permissão
        $require = function ($controller, string $entity, $id, string $permission) use ($find) {
            $controller->requireAuthentication();
            $find($entity, $id)->checkPermission($permission);
        };

        // Sincronizar ou importar inscrições entre fases altera a oportunidade
        $app->hook('ALL(opportunity.<<syncRegistrations|importPreviousPhaseRegistrations>>):before', function () use ($require) {
            $require($this, 'Opportunity', $this->urlData['id'] ?? null, '@control');
        });

        // Imprimir inscrição: sem permissão responde 403 e inexistente, 404. Prioridade
        // menor que 10 para rodar antes dos hooks do núcleo, que quebram sem inscrição.
        $app->hook('GET(registration.registrationPrint):before', function () use ($require) {
            $require($this, 'Registration', $this->urlData['id'] ?? null, 'view');
        }, 1);

        // Plano de trabalho: mesma permissão da ficha de inscrição que o exibe
        $app->hook('GET(workplan.index):before', function () use ($require) {
            $require($this, 'Registration', $this->data['id'] ?? null, 'view');
        });

        // Editar o plano: mesma permissão de editar a inscrição naquele momento. O
        // núcleo grava metas e entregas pelo id recebido, então cada uma precisa
        // pertencer ao plano da própria inscrição.
        $app->hook('POST(workplan.save):before', function () use ($app, $find, $require) {
            $registration_id = $this->data['registrationId'] ?? null;
            $require($this, 'Registration', $registration_id, 'modify');

            $check_plan = function ($workplan) use ($app, $registration_id) {
                if ($workplan->registration->id != $registration_id) {
                    $app->pass();
                }
            };
            foreach ($this->data['workplan']['goals'] ?? [] as $goal) {
                if (!empty($goal['id'])) {
                    $check_plan($find(Goal::class, $goal['id'])->workplan);
                }
                foreach ($goal['deliveries'] ?? [] as $delivery) {
                    if (!empty($delivery['id'])) {
                        $check_plan($find(Delivery::class, $delivery['id'])->goal->workplan);
                    }
                }
            }
        });

        $app->hook('DELETE(workplan.goal):before', function () use ($find) {
            $this->requireAuthentication();
            $goal = $find(Goal::class, $this->data['id'] ?? null);
            $goal->workplan->registration->checkPermission('modify');
        });

        $app->hook('DELETE(workplan.delivery):before', function () use ($find) {
            $this->requireAuthentication();
            $delivery = $find(Delivery::class, $this->data['id'] ?? null);
            $delivery->goal->workplan->registration->checkPermission('modify');
        });

        // Equipe de suporte: mesma permissão da tela e da rota que a configuram
        $app->hook('GET(support.getAgentsRelation):before', function () use ($require) {
            $require($this, 'Opportunity', $this->urlData['opportunityId'] ?? null, '@control');
        });

        // O núcleo quebra com agente de suporte ainda sem permissões definidas
        $app->hook('GET(support.settings):before', function () use ($find, $require) {
            $id = $this->data['id'] ?? null;
            $require($this, 'Opportunity', $id, '@control');
            foreach ($find('Opportunity', $id)->agentRelations as $relation) {
                if ($relation->group === '@support' && $relation->metadata === null) {
                    $relation->metadata = [];
                }
            }
        });

        $app->hook('GET(support.supportConfig):before', function () use ($require) {
            $require($this, 'Opportunity', $this->urlData['id'] ?? null, '@control');
        });

        // Exportar planilha: mesma permissão da tela que oferece cada exportação.
        // As tabelas de agentes, espaços etc. só aparecem para admin.
        $app->hook('POST(spreadsheets.entities):before', function () use ($app) {
            $this->requireAuthentication();
            if (!$app->user->is('admin')) {
                $this->errorJson(i::__('Permissão negada'), 403);
            }
        });

        $app->hook('POST(spreadsheets.<<registrations|evaluations>>):before', function () use ($app, $require) {
            $this->requireAuthentication();
            if (($this->data['ownerType'] ?? null) !== 'opportunity') {
                $app->pass();
            }
            $require($this, 'Opportunity', $this->data['ownerId'] ?? null, '@control');
        });

        // Planilhas exportadas são arquivos privados: mesma permissão do download
        $app->hook('GET(spreadsheets.filesByGroup):before', function () use ($app, $require) {
            $entity = ucfirst((string) ($this->data['entityType'] ?? ''));
            if (!in_array($entity, ['Agent', 'Space', 'Event', 'Project', 'Opportunity', 'User'], true)) {
                $this->requireAuthentication();
                $app->pass();
            }
            $require($this, $entity, $this->data['id'] ?? null, 'viewPrivateFiles');
        });

        // Consulta de usuário por e-mail: restrita como as outras da API de usuários
        $app->hook('API(user.getId):before', function () use ($app) {
            if (!$app->user->is('admin')) {
                $this->errorJson(i::__('Permissão negada'), 403);
            }
        });
    }

    /**
     * Configuração de autenticação que pode ir para o navegador.
     *
     * A configuração completa contém segredos (client_secret, chave secreta do
     * reCAPTCHA, salt). Por isso a lista é do que é permitido: um campo novo só
     * chega à página se for incluído aqui.
     */
    function getPublicAuthConfig(array $config): array {
        $strategies = [];
        foreach ((array) ($config['strategies'] ?? []) as $name => $strategy) {
            $strategies[$name] = array_intersect_key(
                (array) $strategy,
                array_flip(['visible', 'button_text'])
            );
        }

        return [
            'google-recaptcha-sitekey' => $config['google-recaptcha-sitekey'] ?? false,
            'strategies' => (object) $strategies,
        ];
    }

    /**
     * Texto de apresentação de cada seção, usado no topo das listagens
     * (componente search) e nos cards da página inicial (home-entities).
     * "tip" e "link" apontam a seção vizinha, para quem procurava outra coisa.
     */
    function getSectionDescriptions(): array {
        $app = App::i();

        return [
            'turismo' => [
                'text' => i::__('Descubra o que visitar em Uberlândia: atrativos naturais, patrimônio histórico, gastronomia, hospedagem, compras, estruturas esportivas, templos e outros pontos de interesse para moradores e visitantes.'),
                'tip' => i::__('Procurando teatros, museus e bibliotecas?'),
                'link' => ['label' => i::__('Veja a seção Espaços'), 'url' => $app->createUrl('search', 'spaces')],
            ],
            'opportunity' => [
                'text' => i::__('Encontre editais, chamamentos, prêmios, oficinas e outras oportunidades da cultura e do turismo. Confira os prazos e as regras de cada uma e faça sua inscrição pela própria plataforma.'),
            ],
            'agent' => [
                'text' => i::__('Conheça artistas, grupos, coletivos, produtores e instituições que fazem a cultura de Uberlândia. Cada perfil é criado e mantido pelo próprio agente, que escolhe quais informações deseja tornar públicas.'),
            ],
            'event' => [
                'text' => i::__('Confira a agenda cultural da cidade: shows, espetáculos, exposições, oficinas e outras atividades com data, horário e local definidos.'),
                'tip' => i::__('Quer conhecer festivais, programas e editais completos?'),
                'link' => ['label' => i::__('Veja a seção Projetos'), 'url' => $app->createUrl('search', 'projects')],
            ],
            'space' => [
                'text' => i::__('Conheça os locais onde a cultura acontece em Uberlândia: teatros, museus, bibliotecas, centros culturais, salas de cinema e outros espaços dedicados às atividades artísticas e culturais.'),
                'tip' => i::__('Procurando onde comer, se hospedar ou passear?'),
                'link' => ['label' => i::__('Veja a seção Turismo'), 'url' => $app->createUrl('search', 'turismo')],
            ],
            'project' => [
                'text' => i::__('Conheça as iniciativas culturais de médio e longo prazo, como festivais, mostras, programas, leis de incentivo e editais. Um projeto pode reunir vários eventos ao longo do tempo. Por exemplo, o Festival Municipal de Cultura é um projeto, e cada apresentação dentro dele é um evento.'),
                'tip' => i::__('Quer saber o que acontece em uma data específica?'),
                'link' => ['label' => i::__('Veja a seção Eventos'), 'url' => $app->createUrl('search', 'events')],
            ],
        ];
    }

    /**
     * Comissão de avaliação e equipe de suporte só saem do servidor para quem tem
     * @control da oportunidade. Os demais recebem apenas o próprio vínculo.
     *
     * A limpeza atua sobre o resultado já montado para a requisição. O cache que os
     * usuários compartilham guarda só as linhas do banco, então nada se mistura.
     */
    protected function hideInternalTeam(): void {
        $app = App::i();
        $theme = $this;

        // Nas telas embutidas $this é o tema BaseV1: os métodos deste tema vêm de $theme
        $app->hook('mapas.printJsObject:before', function () use ($theme) {
            foreach ($this->jsObject as $key => $value) {
                $this->jsObject[$key] = $theme->withoutInternalTeam($value);
            }

            $config = $this->jsObject['config'] ?? [];

            // Aba "Avaliadores" da inscrição: a tela só a mostra para gestores, mas a
            // lista e as avaliações iam na página do inscrito.
            if (isset($config['registrationEvaluationTab'])) {
                foreach ($config['registrationEvaluationTab'] as $key => $by_phase) {
                    foreach ($by_phase as $opportunity_id => $data) {
                        if (!$theme->controlsOpportunity($opportunity_id)) {
                            $config['registrationEvaluationTab'][$key][$opportunity_id] = [];
                        }
                    }
                }
            }

            // Lista de avaliações: o filtro por avaliador só existe para gestores.
            if (isset($config['opportunityEvaluationsTable']) && ($entity = $this->controller->requestedEntity)) {
                $opportunity = $theme->getOpportunityFromEntity($entity);
                if (!$opportunity || !$theme->controlsOpportunity($opportunity->id)) {
                    $user_id = App::i()->user->id;
                    $table = &$config['opportunityEvaluationsTable'];
                    $table['committee'] = array_values(array_filter(
                        $table['committee'],
                        fn ($item) => in_array($item['value'], ['all', $user_id], true)
                    ));
                    $table['valuersMetadata'] = array_intersect_key($table['valuersMetadata'], [$user_id => true]);
                    unset($table);
                }
            }

            $this->jsObject['config'] = $config;
        });

        // Cobre as listagens e as consultas aninhadas (inscrição, projeto) de qualquer rota.
        $app->hook('ApiQuery(<<*Opportunity|EvaluationMethodConfiguration|Registration>>).findResult', function (&$result) use ($theme) {
            $result = $theme->withoutInternalTeam($result);
        });

        $app->hook('API.findOne(<<*>>).result', function ($api_params, &$result) use ($theme) {
            $result = $theme->withoutInternalTeam($result);
        });

        $app->hook('API(opportunity.phases):before', function () use ($app, $theme) {
            /** @var \MapasCulturais\Controllers\Opportunity $this */
            if ($opportunity = $app->repo('Opportunity')->find($this->data['@opportunity'] ?? 0)) {
                $this->json($theme->withoutInternalTeam($opportunity->phases));
            }
        });

        // A API de avaliações não verifica permissão: entregava pareceres e avaliadores a
        // qualquer visitante. Nenhuma tela a consulta; cada um lê só as próprias avaliações.
        $app->hook('API.<<find|findOne>>(registrationevaluation).params', function (&$api_params) use ($app) {
            if ($app->user->is('admin')) {
                return;
            }
            foreach (array_keys($api_params) as $key) {
                if (strtolower($key) === '@or') {
                    unset($api_params[$key]);
                }
            }
            $api_params['user'] = 'EQ(' . (int) $app->user->id . ')';
        });

        $app->hook('GET(support.list):before', function () {
            /** @var \Support\Controller $this */
            $this->requireAuthentication();
            $this->entityClassName = \MapasCulturais\Entities\Opportunity::class;
            $opportunity = $this->requestedEntity;
            if ($opportunity && !$opportunity->isSupportUser(App::i()->user)) {
                $opportunity->checkPermission('@control');
            }
        });
    }

    function controlsOpportunity($id): bool {
        $app = App::i();
        $opportunity = $id ? $app->repo('Opportunity')->find($id) : null;
        if (!$opportunity) {
            return false;
        }

        // Algumas rotas consultam com o controle de acesso desligado, e aí canUser()
        // responde sempre sim. Aqui vale a permissão real de quem está logado.
        $disabled = 0;
        while (!$app->isAccessControlEnabled()) {
            $app->enableAccessControl();
            $disabled++;
        }

        try {
            return $opportunity->canUser('@control');
        } finally {
            while ($disabled-- > 0) {
                $app->disableAccessControl();
            }
        }
    }

    /**
     * Copia os dados de saída sem a comissão (todos os grupos da configuração de
     * avaliação), a equipe de suporte (grupo @support da oportunidade) e a lista de
     * avaliadores da inscrição. Os outros grupos de agentes relacionados não mudam.
     */
    function withoutInternalTeam($data) {
        $is_object = $data instanceof \stdClass;
        if (!$is_object && !is_array($data)) {
            return $data;
        }

        $app = App::i();
        $node = array_map(fn ($value) => $this->withoutInternalTeam($value), (array) $data);
        $type = $node['@entityType'] ?? null;
        $id = $node['id'] ?? null;

        $relations = array_intersect(['agentRelations', 'relatedAgents'], array_keys(array_filter($node)));
        if ($relations && in_array($type, ['opportunity', 'evaluationmethodconfiguration'])) {
            $is_committee = $type === 'evaluationmethodconfiguration';
            if ($is_committee) {
                $configuration = $id ? $app->repo('EvaluationMethodConfiguration')->find($id) : null;
                $id = $configuration ? $configuration->opportunity->id : null;
            }

            if (!$this->controlsOpportunity($id)) {
                foreach ($relations as $key) {
                    $groups = (array) $node[$key];
                    foreach ($groups as $group => $items) {
                        // getAgentRelations() devolve a lista sem agrupar
                        $is_list = !is_array($items);
                        $group_name = $is_list ? ($items->group ?? null) : $group;
                        if (!$is_committee && $group_name !== '@support') {
                            continue;
                        }
                        $own = array_values(array_filter($is_list ? [$items] : $items, fn ($item) => $this->isOwnRelation($item)));
                        if (!$own) {
                            unset($groups[$group]);
                        } elseif (!$is_list) {
                            $groups[$group] = $own;
                        }
                    }
                    $node[$key] = array_is_list((array) $node[$key]) ? array_values($groups) : $groups;
                }
            }
        }

        $valuers = array_intersect(
            ['valuers', 'valuersExceptionsList', 'valuersIncludeList', 'valuersExcludeList'],
            array_keys($node)
        );
        if ($valuers && $type === 'registration') {
            $registration = $id ? $app->repo('Registration')->find($id) : null;
            if (!$registration || !$this->controlsOpportunity($registration->opportunity->id)) {
                foreach ($valuers as $key) {
                    $node[$key] = $key === 'valuers' ? array_intersect_key((array) $node[$key], [$app->user->id => true]) : null;
                }
            }
        }

        return $is_object ? (object) $node : $node;
    }

    /** O item (relação ou agente, como entidade ou já convertido) é do usuário logado? */
    protected function isOwnRelation($item): bool {
        $app = App::i();
        if ($app->user->is('guest')) {
            return false;
        }

        $agent = is_array($item) ? ($item['agent'] ?? $item) : ($item->agent ?? $item);
        $agent_id = is_array($agent) ? ($agent['id'] ?? null) : ($agent->id ?? null);
        $agent = $agent_id ? $app->repo('Agent')->find($agent_id) : null;

        return $agent && $agent->user && $agent->user->id === $app->user->id;
    }

    function addDocumentMetas() {
        $app = App::i();
        $entity = $this->controller->requestedEntity;
        $site_name = $app->siteName;
        $image_url_twitter = $app->view->asset($app->config['share.image_twitter'], false);
        $image_url = $app->view->asset($app->config['share.image'], false);
        $title = $app->view->getTitle($entity);
        if ($entity) {
            $description = $entity->shortDescription ? $entity->shortDescription : $title;
            if ($entity->avatar && $entity->avatar->transform('avatarBig')){
                $image_url = $entity->avatar->transform('avatarBig')->url;
                $image_url_twitter = $entity->avatar->transform('avatarBig')->url;
            }
        } else {
            $description = $app->siteDescription;
        }
        // for google
        $this->documentMeta[] = array("name" => 'description', 'content' => $description);
        $this->documentMeta[] = array("name" => 'keywords', 'content' => $site_name);
        $this->documentMeta[] = array("name" => 'author', 'content' => $site_name);
        $this->documentMeta[] = array("name" => 'copyright', 'content' => $site_name);
        $this->documentMeta[] = array("name" => 'application-name', 'content' => $site_name);
        // for twitter
        $this->documentMeta[] = array("name" => 'twitter:card', 'content' => 'photo');
        $this->documentMeta[] = array("name" => 'twitter:title', 'content' => $title);
        $this->documentMeta[] = array("name" => 'twitter:description', 'content' => $description);
        $this->documentMeta[] = array("name" => 'twitter:image', 'content' => $image_url_twitter);
        // for facebook/Linkedin
        $this->documentMeta[] = array("property" => 'og:title', 'content' => $title);
        $this->documentMeta[] = array("property" => 'og:type', 'content' => 'article');
        $this->documentMeta[] = array("property" => 'og:image', 'content' => $image_url);
        $this->documentMeta[] = array("property" => 'og:image:url', 'content' => $image_url);
        $this->documentMeta[] = array("property" => 'og:description', 'content' => $description);
        $this->documentMeta[] = array("property" => 'og:site_name', 'content' => $site_name);
        $this->documentMeta[] = array("property" => 'og:image:width', 'content' => "1200");
        $this->documentMeta[] = array("property" => 'og:image:height', 'content' => "630");
        
        if ($entity) {
            $this->documentMeta[] = array("property" => 'og:url', 'content' => $entity->singleUrl);
            $this->documentMeta[] = array("property" => 'og:published_time', 'content' => $entity->createTimestamp->format('Y-m-d'));
        }
    }
}
