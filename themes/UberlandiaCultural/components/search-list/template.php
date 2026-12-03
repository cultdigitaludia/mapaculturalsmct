<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 */

use MapasCulturais\i;

$this->import('
    entity-card
    mc-avatar
    mc-entities
    search-keyword
');

$resultLabels = [
    'agent' => [i::__('agente cultural'), i::__('agentes culturais')],
    'space' => [i::__('espaço'), i::__('espaços')],
    'turismo' => [i::__('ponto turístico'), i::__('pontos turísticos')],
    'project' => [i::__('projeto'), i::__('projetos')],
    'opportunity' => [i::__('oportunidade'), i::__('oportunidades')],
];
?>
<div class="grid-12 search-list search-list--with-toolbar search-list--records">
    <section class="col-8 search-list__main">
        <mc-entities :type="type" :select="select" :query="query" :order="order" :limit="limit" watch-query>
            <template #load-more="{entities, loadMore}">
                <div class="load-more">
                    <mc-loading :condition="entities.loadingMore"></mc-loading>
                    <button class="button--large button button--primary-outline" v-if="!entities.loadingMore" @click="loadMore()"><?php i::_e('Carregar Mais') ?></button>
                </div>
            </template>

            <template #header>
                <div class="search-list__order">
                    <search-keyword :pseudo-query="pseudoQuery"></search-keyword>
                    <div class="field">
                        <span class="search-list__order-label" aria-hidden="true"><?= i::__('Ordenar por') ?></span>
                        <select v-model="selectedOrder" aria-label="<?= i::esc_attr__('Ordenar resultados') ?>">
                            <option value="name ASC"> <?php i::_e('Ordem alfabética (A - Z)') ?> </option>
                            <option value="name DESC"> <?php i::_e('Ordem alfabética (Z - A)') ?> </option>
                            <option value="createTimestamp ASC"> <?php i::_e('Mais antigas primeiro') ?> </option>
                            <option value="createTimestamp DESC"> <?php i::_e('Mais recentes primeiro') ?> </option>
                            <option value="updateTimestamp DESC"> <?php i::_e('Modificadas recentemente') ?> </option>
                            <option value="updateTimestamp ASC"> <?php i::_e('Modificadas há mais tempo') ?> </option>
                            <option v-if="type == 'opportunity'" value="registrationFrom ASC"> <?php i::_e('Início das inscrições (recentes-antigas)') ?> </option>
                            <option v-if="type == 'opportunity'" value="registrationFrom DESC"> <?php i::_e('Início das inscrições (antigas-recentes)') ?> </option>
                        </select>
                    </div>
                </div>
            </template>

            <template #loading="{entities}">
                <div>
                    <mc-loading :condition="entities.loading"></mc-loading>
                </div>
            </template>

            <template #empty="{entities}">
                <div class="panel__row noEntity">
                    <p v-if="entities.error" role="alert"><?= i::__('Não foi possível carregar os resultados.') ?></p>
                    <p v-else><?= i::__('Nenhum resultado encontrado.') ?></p>
                </div>
            </template>

            <template #default="{entities}">
                <div>
                    <div class="grid-12">
                        <entity-card :entity="entity" v-for="entity in entities" :key="entity.__objectId" class="col-12">
                            <template #avatar>
                                <mc-avatar :entity="entity" size="medium"></mc-avatar>
                            </template>
                            <template #type> <span>{{typeText}} <span :class="['upper', entity.__objectType+'__color']">{{entity.type?.name}}</span></span></template>
                        </entity-card>
                    </div>
                </div>
            </template>
            <template #footer="{entities}">
                <p class="search-list__total" role="status">
                    <template v-if="entities.metadata.count != null">
                        {{ entities.metadata.count.toLocaleString('pt-BR') }}
                        {{ (<?= htmlspecialchars(json_encode($resultLabels), ENT_QUOTES, 'UTF-8') ?>)[pseudoQuery['@secao'] === 'turismo' ? 'turismo' : type]?.[entities.metadata.count === 1 ? 0 : 1] }}
                    </template>
                </p>
            </template>
        </mc-entities>
    </section>
    <aside class="col-4 search-list__filter">
        <div class="search-list__filter--filter">
            <slot name="filter"></slot>
        </div>
    </aside>
</div>
