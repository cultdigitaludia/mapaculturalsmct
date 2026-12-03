<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 */

use MapasCulturais\i;

$this->import('
    mc-loading
    occurrence-card
    search-filter-event
');
?>
<div class="grid-12 search-list search-list--with-toolbar">
    <section class="col-9 search-list__main">
        <mc-loading :condition="loading && page == 1"></mc-loading>
        <div v-if="!loading || page > 1" class="search-list__cards">
            <div class="grid-12">
                <p v-if="failed" role="alert" class="col-12"><?= i::__('Não foi possível carregar os eventos.') ?></p>
                <p v-else-if="!occurrences.length" role="status" class="col-12"><?= i::__('Nenhum evento encontrado para este período.') ?></p>
                <div v-for="(occurrence, index) in occurrences" :key="occurrence._reccurrence_string" class="col-12">
                    <div v-if="newDate(occurrence, index)" class="search-list__cards--date" :class="{'is-today': occurrence.starts.isToday()}">
                        <span class="search-list__cards--date-day" aria-hidden="true">{{ occurrence.starts.day() }}</span>
                        <div>
                            <h2 class="search-list__cards--date-title">
                                <time :datetime="occurrence.starts.date('sql')" :aria-label="occurrence.starts.date('long')">{{ occurrence.starts.month() }}</time>
                            </h2>
                            <p class="search-list__cards--date-context">
                                <strong v-if="occurrence.starts.isToday()"><?= i::__('Hoje') ?></strong>
                                <strong v-else-if="occurrence.starts.isTomorrow()"><?= i::__('Amanhã') ?></strong>
                                <strong v-else-if="occurrence.starts.isYesterday()"><?= i::__('Ontem') ?></strong>
                                <span>{{ occurrence.starts.weekday() }}</span>
                            </p>
                        </div>
                    </div>
                    <occurrence-card :occurrence="occurrence"></occurrence-card>
                </div>

                <div v-if="occurrences.metadata?.page < occurrences.metadata?.numPages" class="col-12 load-more">
                    <mc-loading :condition="loading && page > 1"></mc-loading>
                    <button v-if="!loading" class="button--large button button--primary-outline" @click="loadMore()"><?php i::_e('Carregar Mais') ?></button>
                </div>
            </div>
        </div>
        <p class="search-list__total" role="status" v-if="eventTotal != null">
            {{ eventTotal.toLocaleString('pt-BR') }}
            <template v-if="eventTotal === 1"><?= i::__('evento') ?></template>
            <template v-else><?= i::__('eventos') ?></template>
        </p>
    </section>
    <aside class="col-3 search-list__filter">
        <div class="search-list__filter--filter">
            <search-filter-event :pseudo-query="pseudoQuery" search-in-panel></search-filter-event>
        </div>
    </aside>
</div>
