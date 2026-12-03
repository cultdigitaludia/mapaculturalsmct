app.component('home-map', {
    template: $TEMPLATES['home-map'],

    setup() {
        const global = useGlobalState();
        return { global }
    },

    created() {
        const spaceAPI = new API('space');
        const agentAPI = new API('agent');

        const query = { ...this.query };

        query['@select'] = 'id,type,name,location,singleUrl';
        query['@order'] = this.order;
        query['location'] = '!EQ([0,0])';

        if(this.limit) {
            query['@limit'] = this.limit;
        }

        if (!this.hideSpaces) {
            spaceAPI.find(query, null, true).then(spaces => { this.spaces = spaces; }).catch(console.error);
        }
        if (!this.hideAgents) {
            agentAPI.find(query, null, true).then(agents => { this.agents = agents; }).catch(console.error);
        }
        if (this.global.enabledEntities.events && !this.hideEvents && !this.hideSpaces) {
            this.loadEventCounts().catch(console.error);
        }
    },

    beforeUnmount() {
        this.popupObserver?.disconnect();
        const leaflet = this.leaflet;
        if (leaflet) {
            leaflet.off('layeradd', this.onLayerAdd);
            leaflet.off('popupopen', this.onPopupOpen);
            leaflet.off('popupclose', this.onPopupClose);
            leaflet.markersGroup.off('animationend spiderfied', this.updateBadges);
        }
    },

    data() {
        const today = new Date();
        return {
            agents: [],
            spaces: [],
            mapReady: false,
            eventCounts: {},
            period: {
                '@from': new McDate(today).date('sql'),
                '@to': new McDate(Dates.addDays(today, this.eventDays)).date('sql'),
            },
            popupTarget: null,
            popupSpaceId: null,
        };
    },

    computed: {
        entities() {
            if (!this.mapReady) {
                return [];
            }
            const spaces = this.global.enabledEntities.spaces && !this.hideSpaces ? this.spaces : [];
            const agents = this.global.enabledEntities.agents && !this.hideAgents ? this.agents : [];
            return Vue.shallowReactive([...spaces, ...agents]);
        },
    },

    props: {
        limit: {
            type: Number
        },
        order: {
            type: String,
            default: 'createTimestamp DESC'
        },
        query: {
            type: Object,
            default: {}
        },
        text: String,
        hideAgents: {
            type: Boolean,
            default: false
        },
        hideSpaces: {
            type: Boolean,
            default: false
        },
        hideEvents: {
            type: Boolean,
            default: false
        },
        eventDays: {
            type: Number,
            default: 30
        },
    },

    methods: {
        async loadEventCounts() {
            const occurrences = await new API('event').fetch('occurrences', {
                ...this.period,
                '@select': 'id',
                'space:@select': 'id',
                'event:@select': 'id',
            }, { raw: true, rawProcessor: occurrence => occurrence });

            const counts = {};
            for (const { space } of occurrences) {
                if (space?.id) {
                    counts[space.id] = (counts[space.id] || 0) + 1;
                }
            }
            this.eventCounts = counts;
            this.updateBadges();
        },

        eventCount(entity) {
            const type = entity?.__objectType || entity?.['@entityType'];
            return type === 'space' ? this.eventCounts[entity.id] : 0;
        },

        onMapReady(leaflet, center) {
            this.leaflet = leaflet;
            leaflet.on('layeradd', this.onLayerAdd);
            leaflet.on('popupopen', this.onPopupOpen);
            leaflet.on('popupclose', this.onPopupClose);
            leaflet.markersGroup.on('animationend spiderfied', this.updateBadges);
            leaflet.setView(center, 12);
            this.mapReady = true;
            this.updateBadges();
        },

        onLayerAdd({ layer }) {
            this.updateBadge(layer);
        },

        updateBadges() {
            this.leaflet?.markersGroup.eachLayer(this.updateBadge);
        },

        updateBadge(marker) {
            const count = this.eventCount(marker.entity);
            const icon = count && marker.getElement()?.querySelector('.mc-map-marker');
            if (!icon) {
                return;
            }

            icon.classList.add('has-events');
            let badge = icon.querySelector('.mc-map-marker__badge');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'mc-map-marker__badge';
                icon.append(badge);
            }
            badge.textContent = count.toLocaleString('pt-BR');
            badge.setAttribute('aria-hidden', 'true');
            const label = Utils.getTexts('home-map')('event badge label', { count: badge.textContent });
            marker.getElement().setAttribute('aria-label', `${marker.entity.name}. ${label}`);
        },

        onPopupOpen({ popup }) {
            // O mc-map copia o HTML do slot para o Leaflet. Teleport mantém
            // o componente Vue reativo dentro da cópia visível.
            const content = popup.getElement()?.querySelector('.leaflet-popup-content');
            this.popupTarget = content?.querySelector('[data-home-map-space]') ?? null;
            this.popupSpaceId = this.popupTarget?.dataset.homeMapSpace ?? null;
            if (this.popupTarget) {
                // Preserve os nós da agenda quando o Leaflet recalcular o popup.
                const liveContent = document.createElement('div');
                liveContent.append(...content.childNodes);
                popup.setContent(liveContent);
                this.popupObserver = new ResizeObserver(() => popup.update());
                this.popupObserver.observe(this.popupTarget);
            }
        },

        onPopupClose() {
            this.popupObserver?.disconnect();
            this.popupTarget = null;
            this.popupSpaceId = null;
        },
    },
});
