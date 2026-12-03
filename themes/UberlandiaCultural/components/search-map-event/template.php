<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 *
 * Sobrescrita do tema UberlandiaCultural baseada no componente oficial do
 * MapasCulturais v7.8.14. Diferenças no painel de eventos do espaço:
 * cabeçalho fixo com o espaço e o botão de fechar, separador de datas no
 * padrão da listagem de eventos e mensagem própria quando não há eventos no
 * período. Ao atualizar o MapasCulturais, compare com a nova versão oficial.
 */

use MapasCulturais\i;

$this->import('
    mc-entities
    mc-icon
    mc-link
    occurrence-card
    search-filter-event
    search-map
');
?>
<search-map type="space" endpoint="findByEvents" :pseudo-query="pseudoQuery" :entityRawProcessor="spaceRawProcessor" @open-popup="open($event)" @close-popup="close($event)">
    <template #filter>
        <search-filter-event :pseudo-query="pseudoQuery" position="map"></search-filter-event>
    </template>
</search-map>

<aside v-if="space" class="search-map__events" aria-label="<?php i::esc_attr_e('Eventos no espaço selecionado') ?>">
    <div class="search-map__events--header">
        <div class="search-map__events--header-text">
            <span class="search-map__events--kicker"><?= i::__('Eventos neste espaço') ?></span>
            <mc-link :entity="space" class="search-map__events--space"></mc-link>
            <p class="search-map__events--adress" v-if="space.endereco">
                <mc-icon name="map-pin"></mc-icon>
                <span>{{space.endereco}}</span>
            </p>
        </div>
        <button type="button" class="search-map__events--close" @click="close()" aria-label="<?php i::esc_attr_e('Fechar lista de eventos') ?>">
            <mc-icon name="close"></mc-icon>
        </button>
    </div>

    <mc-entities type="event" endpoint="occurrences" :raw-processor="occurrenceRawProcessor" :query="spaceQuery" watch-query>
        <template #default="{entities}">
            <template v-for="occurrence in entities" :key="occurrence._reccurrence_string">
                <div v-if="newDate(occurrence)" class="search-map__events--date" :class="{'is-today': occurrence.starts.isToday()}">
                    <span class="search-map__events--date-day">{{occurrence.starts.day()}}</span>
                    <span class="search-map__events--date-text">
                        <strong>{{occurrence.starts.month()}}</strong>
                        <span>
                            <template v-if="occurrence.starts.isToday()"><?= i::__('Hoje') ?> · </template>
                            <template v-else-if="occurrence.starts.isTomorrow()"><?= i::__('Amanhã') ?> · </template>
                            {{occurrence.starts.weekday()}}
                        </span>
                    </span>
                    <span class="search-map__events--date-line"></span>
                </div>
                <occurrence-card :occurrence="occurrence" hide-space></occurrence-card>
            </template>
        </template>
        <template #empty>
            <p class="search-map__events--empty"><?= i::__('Nenhum evento neste espaço no período selecionado.') ?></p>
        </template>
        <template #loading>
            <div class="search-map__events--loading">
                <mc-icon name="loading"></mc-icon>
            </div>
        </template>
    </mc-entities>
</aside>
