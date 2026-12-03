<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 */

use MapasCulturais\i;

$this->import('mc-icon');
?>
<section class="home-numbers" aria-label="<?php i::esc_attr_e('O Mapa em números') ?>">
    <ul class="home-numbers__grid">
        <li class="home-numbers__item home-numbers__item--event">
            <a class="home-numbers__link" href="<?= $app->createUrl('search', 'events') ?>">
                <span class="home-numbers__icon" aria-hidden="true"><mc-icon name="event"></mc-icon></span>
                <span class="home-numbers__text">
                    <strong><span v-if="totals.event != null" aria-hidden="true">+</span>{{ formatNumber(totals.event, false) }}</strong>
                    <span class="home-numbers__label"><?= $this->text('registered-events', i::__('eventos cadastrados')) ?></span>
                    <span v-if="monthlyEvents" class="home-numbers__badge"><span aria-hidden="true">+</span>{{ formatNumber(monthlyEvents, false) }}&nbsp;<?= $this->text('monthly-events', i::__('este mês')) ?></span>
                </span>
            </a>
        </li>
        <li class="home-numbers__item home-numbers__item--agent">
            <a class="home-numbers__link" href="<?= $app->createUrl('search', 'agents') ?>">
                <span class="home-numbers__icon" aria-hidden="true"><mc-icon name="agent"></mc-icon></span>
                <span class="home-numbers__text">
                    <strong><span v-if="totals.agent != null" aria-hidden="true">+</span>{{ formatNumber(totals.agent, false) }}</strong>
                    <span class="home-numbers__label"><?= $this->text('registered-agents', i::__('agentes culturais cadastrados')) ?></span>
                </span>
            </a>
        </li>
        <li class="home-numbers__item home-numbers__item--space">
            <a class="home-numbers__link" href="<?= $app->createUrl('search', 'spaces') ?>">
                <span class="home-numbers__icon" aria-hidden="true"><mc-icon name="space"></mc-icon></span>
                <span class="home-numbers__text">
                    <strong><span v-if="totals.space != null" aria-hidden="true">+</span>{{ formatNumber(totals.space, false) }}</strong>
                    <span class="home-numbers__label"><?= $this->text('registered-spaces', i::__('espaços e pontos turísticos cadastrados')) ?></span>
                </span>
            </a>
        </li>
    </ul>
</section>
