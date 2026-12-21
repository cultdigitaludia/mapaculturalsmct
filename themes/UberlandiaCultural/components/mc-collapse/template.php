<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 *
 * Cópia do componente do MapasCulturais v7.8.14. Diferença: os acionadores de abrir
 * e fechar recebem foco e funcionam pelo teclado. Compare ao atualizar o núcleo.
 */

use MapasCulturais\i;
?>

<div class="mc-collapse">
    <div class="mc-collapse__header">
        <slot name="header"></slot>
    </div>

    <div v-if="hasSlot('content')" class="mc-collapse__body">
        <div :class="['mc-collapse__toggle', {'expanded':expanded}]">
            <div class="mc-collapse__content">
                <div class="mc-collapse__toggle-close">
                    <button type="button" class="button button--icon button--text button--sm" @click="close(); $refs.toggle.focus()" aria-label="<?= i::esc_attr__('Fechar opções avançadas') ?>">
                        <mc-icon name="close" aria-hidden="true"></mc-icon>
                    </button>
                </div>

                <slot name="content"></slot>
            </div>
        </div>

        <div class="mc-collapse__toggle-button">
            <button ref="toggle" type="button" @click="toggle()" class="button button--icon button--sm" :aria-expanded="expanded ? 'true' : 'false'">
                <?= i::__('Opções avançadas') ?>
                <mc-icon :name="icon"></mc-icon>
            </button>
        </div>
    </div>
</div>
