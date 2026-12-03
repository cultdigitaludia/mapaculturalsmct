<?php
/**
 * @var MapasCulturais\App $app
 * @var MapasCulturais\Themes\BaseV2\Theme $this
 */
use MapasCulturais\i;
$cityCenter = json_encode([
    (float) ($app->config['maps.latitude'] ?? -18.9186),
    (float) ($app->config['maps.longitude'] ?? -48.2772),
]);
$this->import('
    mc-map 
    mc-map-card
    home-map-events
');
?>
<!--TODO: Trocar a constante "true" abaixo por uma configuração que força a desativação do mapa. Ex: global.disableHomeMap = true -->
<div v-if="global.enabledEntities.spaces || global.enabledEntities.agents || global.enabledEntities.events" class="home-map">
    <div class="home-map__header">
        <label class="title"><?= $this->text('title', i::__('Visualize também no mapa')) ?></label>
        <label class="description"><?= $this->text('description', i::__('Os agentes, espaços e eventos cadastrados contam com a geolocalização de seus endereços, encontre-os aqui:')) ?></label>
    </div>

    <div class="home-map__content">
        <mc-map
            :entities="entities"
            @ready="onMapReady($event, <?= $cityCenter ?>)">
            <template #popup="{entity}">
                <mc-map-card :entity="entity"></mc-map-card>
                <div v-if="eventCount(entity)" :data-home-map-space="entity.id"></div>
            </template>
        </mc-map>
        <teleport v-if="popupTarget" :to="popupTarget">
            <home-map-events :key="popupSpaceId" :space-id="popupSpaceId" :period="period"></home-map-events>
        </teleport>
    </div>
</div>
