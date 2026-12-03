<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 */

use MapasCulturais\i;

$this->import('
    mc-icon
    search-keyword
');
?>
<div class="search-filter" :class="'search-filter--'+position">
    <div class="search-filter__actions">
        <search-keyword v-if="!hasListKeyword" :pseudo-query="pseudoQuery"></search-keyword>
        <button ref="toggleButton" type="button" :aria-expanded="showMenu" @click="toggleFilter()" class="search-filter__actions-form-btn button button--primary button--icon">
            <mc-icon name="filter"></mc-icon>
            <?= i::__('Filtrar'); ?>
        </button>
    </div>

    <div :class="['search-filter__filter', {'show': showMenu}]">
        <div class="search-filter__filter-bar">
            <button ref="closeButton" type="button" class="search-filter__filter-close button button--icon" @click="dismissFilter">
                <?= i::__('Fechar filtros') ?> <mc-icon name="close"></mc-icon>
            </button>
        </div>
        <div class="search-filter__filter-content">
            <slot :close-on-mobile="closeOnMobile"><?= i::__('Filtrar'); ?></slot>
        </div>
    </div>
</div>