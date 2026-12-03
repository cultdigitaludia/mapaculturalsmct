<?php

use MapasCulturais\i;

?>
<section class="home-map-events">
    <h3><?= $this->text('title', i::__('Próximos eventos aqui')) ?></h3>
    <div role="status" :aria-busy="loading">
        <p v-if="loading"><?= $this->text('loading', i::__('Carregando eventos…')) ?></p>
        <p v-else-if="failed"><?= $this->text('error', i::__('Não foi possível carregar os eventos.')) ?></p>
        <p v-else-if="!occurrences.length"><?= $this->text('empty', i::__('Nenhum evento nos próximos 30 dias')) ?></p>
        <ul v-else>
            <li v-for="occurrence in occurrences" :key="occurrence._reccurrence_string">
                <a :href="occurrence.event.singleUrl">{{ occurrence.event.name }}</a>
                <time :datetime="occurrence.startsAt">{{ formatStart(occurrence.startsAt) }}</time>
            </li>
        </ul>
    </div>
    <a :href="spaceEventsUrl"><?= $this->text('all-events', i::__('Ver todos os eventos deste espaço')) ?></a>
</section>
