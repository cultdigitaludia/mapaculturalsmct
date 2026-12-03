<?php

use MapasCulturais\i;

$this->import('mc-icon');
?>
<form class="search-filter__actions-form search-keyword" role="search" aria-label="<?= i::esc_attr__('Buscar nesta seção') ?>" @submit.prevent="submitSearch">
    <span class="search-keyword__icon" aria-hidden="true"><mc-icon name="search"></mc-icon></span>
    <input ref="keyword" v-model="keywordDraft" type="search" name="q" maxlength="120" class="search-filter__actions-input"
        :aria-label="searchLabel || '<?= i::esc_attr__('Buscar por nome') ?>'" :placeholder="searchLabel || '<?= i::esc_attr__('Buscar por nome') ?>'" />
    <button v-if="keywordDraft || pseudoQuery['@keyword']" type="button" class="search-filter__clear-search"
        aria-label="<?= i::esc_attr__('Limpar busca') ?>" @click="clearSearch">
        <mc-icon name="close"></mc-icon>
    </button>
    <button type="submit" class="search-filter__actions-button"><?= i::__('Buscar') ?></button>
</form>
