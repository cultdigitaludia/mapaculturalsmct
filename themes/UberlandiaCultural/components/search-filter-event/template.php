<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 */

use MapasCulturais\i;

$this->import('
    mc-icon
    mc-multiselect 
    mc-tag-list
    mc-states-and-cities
    search-filter
    search-keyword
');
?>
<search-filter v-slot="{closeOnMobile}" :position="position" :pseudo-query="pseudoQuery">
    <label class="form__label">
        <?= i::_e('Filtros de eventos') ?>
    </label>
    <search-keyword v-if="searchInPanel" class="search-filter__panel-search" :pseudo-query="pseudoQuery"
        search-label="<?= i::esc_attr__('Buscar eventos') ?>" @submitted="closeOnMobile"></search-keyword>
    <form class="form" @submit="$event.preventDefault()">
        <?php $this->applyTemplateHook('search-filter-event', 'begin') ?>
        <div class="field">
            <label> <?php i::_e('Eventos acontecendo') ?></label>
            <div class="datepicker">
                <datepicker 
                    :teleport="true"
                    :locale="locale" 
                    :weekStart="0"
                    v-model="date" 
                    :enableTimePicker='false' 
                    :format="dateFormat"
                    :presetRanges="presetRanges" 
                    :dayNames="['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sab']"
                    range multiCalendars multiCalendarsSolo autoApply teleport-center utc></datepicker>
                <div class="filter-btn">
                    <button @click="prevInterval()" class="button button--rounded button--outline"> <mc-icon name="arrow-left"></mc-icon> </button>
                    <button @click="nextInterval()" class="button button--rounded button--outline"> <mc-icon name="arrow-right"></mc-icon> </button>
                </div>
            </div>
        </div>
        <div v-if="statesAndCitiesFilterEnabled && hasStatesAndCities" class="field">
            <label><?php i::_e('Estado e Cidade') ?></label>
            <mc-states-and-cities
                v-model:model-states="pseudoQuery['space:En_Estado']"
                v-model:model-cities="pseudoQuery['space:En_Municipio']">
            </mc-states-and-cities>
        </div>
        <div class="field">
            <label> <?php i::_e('Linguagens') ?></label>
            <mc-multiselect :model="pseudoQuery['event:term:linguagem']" :items="terms" placeholder="<?php i::_e('Selecione as linguagens') ?>" hide-filter hide-button></mc-multiselect>
            <mc-tag-list editable :tags="pseudoQuery['event:term:linguagem']" classes="event__background event__color"></mc-tag-list>
        </div>
        <?php $this->applyTemplateHook('search-filter-event', 'end') ?>
        <details class="search-filter__advanced" :open="[pseudoQuery['event:@verified'], pseudoQuery['event:@seals'], pseudoQuery['event:classificacaoEtaria']].some(value => Array.isArray(value) ? value.length : !!value)">
            <summary><?= i::__('Mais filtros') ?> <span v-if="[pseudoQuery['event:@verified'], pseudoQuery['event:@seals'], pseudoQuery['event:classificacaoEtaria']].some(value => Array.isArray(value) ? value.length : !!value)"><?= i::__('· ativos') ?></span></summary>
            <div class="search-filter__advanced-fields">
                <div class="field">
                    <label> <?php i::_e('Status do evento') ?></label>
                    <label class="verified"><input v-model="pseudoQuery['event:@verified']" type="checkbox"> <?php i::_e('Eventos oficiais') ?> </label>
                </div>
                <div v-if="sealsFilterEnabled" class="field">
                    <label> <?php i::_e('Selos') ?></label>
                    <mc-multiselect
                        :model="pseudoQuery['event:@seals']"
                        :items="seals"
                        placeholder="<?php i::_e('Selecione os selos') ?>"
                        hide-filter
                        hide-button>
                    </mc-multiselect>
                    <mc-tag-list
                        editable
                        :tags="pseudoQuery['event:@seals']"
                        :labels="sealsLabels"
                        classes="event__background event__color">
                    </mc-tag-list>
                </div>
                <div class="field">
                    <label> <?php i::_e('Classificação Etária') ?></label>
                    <mc-multiselect :model="pseudoQuery['event:classificacaoEtaria']" placeholder="<?php i::_e('Classificação Etária')?>" :items="ageRating" hide-filter hide-button></mc-multiselect>
                    <mc-tag-list editable :tags="pseudoQuery['event:classificacaoEtaria']" classes="event__background event__color"></mc-tag-list>
                </div>
            </div>
        </details>
    </form>
    <button type="button" class="clear-filter" @click="clearFilters()"><?php i::_e('Limpar todos os filtros') ?></button>
</search-filter>