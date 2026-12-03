<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 */

use MapasCulturais\i;

$this->import('
    search-filter
');
?>
<search-filter :position="position" :pseudo-query="pseudoQuery">
    <form class="form" @submit.prevent>
        <?php $this->applyTemplateHook('search-filter-project', 'begin') ?>
        <label class="form__label">
            <?= i::_e('Filtros de projeto') ?>
        </label>
 
        <div class="field">
            <label> <?php i::_e('Tipos de projetos') ?></label>
            <mc-multiselect :model="pseudoQuery['type']" :items="types" placeholder="<?= i::esc_attr__('Selecione os tipos: ') ?>" hide-filter hide-button></mc-multiselect>
            <mc-tag-list editable :tags="pseudoQuery['type']" :labels="types" classes="project__background project__color"></mc-tag-list>
        </div>
        <?php $this->applyTemplateHook('search-filter-project', 'end') ?>
        <details class="search-filter__advanced" :open="[pseudoQuery['@verified']].some(value => Array.isArray(value) ? value.length : !!value)">
            <summary><?= i::__('Mais filtros') ?> <span v-if="[pseudoQuery['@verified']].some(value => Array.isArray(value) ? value.length : !!value)"><?= i::__('· ativos') ?></span></summary>
            <div class="search-filter__advanced-fields">
                <div class="field">
                    <label> <?php i::_e('Status do projeto') ?> </label>
                    <label class="verified"><input v-model="pseudoQuery['@verified']" type="checkbox"> <?php i::_e('Projetos oficiais') ?> </label>
                </div>
            </div>
        </details>
    </form>
    <button type="button" class="clear-filter" @click="clearFilters()"><?php i::_e('Limpar todos os filtros') ?></button>
</search-filter>