app.component('search-map', {
    template: $TEMPLATES['search-map'],

    // define os eventos que este componente emite
    emits: ['ready', 'openPopup', 'closePopup'],
    
    async mounted(){
        this.api = new API(this.type);
        this.fetchEntities();
    },

    beforeUnmount() {
        clearTimeout(this.refreshTimeout);
        this.requestController?.abort();
    },

    watch: {
        pseudoQuery: {
            handler(pseudoQuery){
                this.requestController?.abort();
                this.loading = true;
                clearTimeout(this.refreshTimeout);

                this.refreshTimeout = setTimeout(() => {
                    this.fetchEntities();
                }, 500)
            },
            deep: true,
        }
    },
    
    data() {
        return {
            loading: false,
            entities: [],
        }
    },
    
    props: {
        type: {
            type: String,
            required: true,
        },
        pseudoQuery: {
            type: Object,
            default: {}
        },
        endpoint: {
            type: String,
            default: 'find'
        },
        entityRawProcessor: {
            type: Function,
            default: (entity) => Utils.entityRawProcessor(entity) 
        }
    },

    methods: {
        async fetchEntities() {
            const query = Utils.parseListingSearchQuery(this.pseudoQuery);
            query['@select'] = 'id,type,name,location,singleUrl';
            query.location ||= '!EQ([0,0])';

            const controller = new AbortController();
            this.requestController?.abort();
            this.requestController = controller;
            this.loading = true;
            try {
                const entities = await this.api.fetch(this.endpoint, query, {
                    raw: true,
                    rawProcessor: this.entityRawProcessor,
                    signal: controller.signal,
                });
                if (!controller.signal.aborted) {
                    this.entities = entities;
                }
            } catch (error) {
                if (!controller.signal.aborted) {
                    this.entities = [];
                    console.error(error);
                }
            } finally {
                if (!controller.signal.aborted) {
                    this.loading = false;
                }
            }
        },
        openPopUp(event) {
            this.$emit('openPopup', event);
            window.dispatchEvent(new CustomEvent('mc-pin-click', {detail:event}));
            
        },
        closePopUp(event) {
            this.$emit('closePopup', event);
        },
    },
});
