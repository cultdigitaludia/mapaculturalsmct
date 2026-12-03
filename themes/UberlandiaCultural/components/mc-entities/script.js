// Sobrescrita do MapasCulturais v7.8.14 para atualizar consultas concorrentes e reiniciar a paginação.
app.component('mc-entities', {
    template: $TEMPLATES['mc-entities'],
    emits: ['fetch', 'loading'],

    data() {
        return {
            abortController: null,
            api: new API(this.type, this.scope || 'default'),
            entities: [],
            page: 1,
            timeout: null,
        }
    },

    setup() { 
        // os textos estão localizados no arquivo texts.php deste componente 
        const text = Utils.getTexts('mc-entities')
        return { text }
    },

    created() {
        if(this.name) {
            this.api.lists.store(this.name, this.entities, this.scope || 'default');
        }

        this.populateQuery(this.query);

        this.entities.query = this.query;
        this.entities.metadata = {};
        this.entities.loading = false;
        this.entities.error = false;
        this.entities.loadingMore = false;
        this.entities.refresh = (debounce) => this.refresh(debounce);
        this.entities.loadMore = () => this.loadMore();
        this.entities.stringifiedQuery = JSON.stringify(this.entities.query)
        if (this.watchQuery) {
            this.$watch(() => ({
                select: this.select,
                ids: this.ids,
                limit: this.limit,
                query: this.query,
                order: this.order,
            }), (current, previous) => {
                if (current.query !== previous.query) {
                    this.entities.query = current.query;
                }
                this.entities.refresh(this.watchDebounce);
            }, { deep: true });
        }

        this.refresh();
    },

    beforeUnmount() {
        clearTimeout(this.timeout);
        this.abortController?.abort();
    },

    props: {
        name: String,
        type: {
            type: String,
            required: true
        },
        select: String,
        ids: Array,
        query: {
            type: Object || String,
            default: {}
        },
        limit: Number,
        permissions: String,
        order: String,
        watchQuery: {
            type: Boolean,
            default: false
        },
        watchDebounce: {
            type: Number,
            default: 500
        },
        endpoint: {
            type: String,
            default: 'find'
        },
        rawProcessor: Function,
        scope: {
            type: String,
            default: 'default'
        },

        emptyTextType: {
            type: Boolean,
            default: false,
        }

    },

    computed: {
        defaultOrder () {
            if ($DESCRIPTIONS[this.type].name) {
                return 'name ASC';
            } else {
                return 'id ASC';
            }
        }
    },

    methods: {
        populateQuery(query) {
            if (this.select) {
                query['@select'] = this.select;
            }

            if (this.ids) {
                query[this.api.$PK] = 'IN(' + this.ids.join(',') + ')'
            }

            if (this.order) {
                query['@order'] = this.order; 
            } else if (!query['@order']) {
                query['@order'] = this.defaultOrder;
            }

            if (this.limit) {
                query['@limit'] = this.limit;
                query['@page'] = this.page;
            }

            if (this.permissions) {
                query['@permissions'] = this.permissions;
            }
        },

        async getDataFromApi() {
            const query = {...this.query, ...this.entities.query};
            this.$emit('loading', query);
            this.populateQuery(query);

            const controller = new AbortController();
            this.abortController?.abort();
            this.abortController = controller;
            const options = {
                list: this.entities,
                refresh: true,
                signal: controller.signal,
            };
            if (this.rawProcessor) {
                options.raw = true;
                options.rawProcessor = this.rawProcessor;
            }

            try {
                const entities = await this.api.fetch(this.endpoint, query, options);
                if (!controller.signal.aborted) {
                    this.$emit('fetch', entities);
                }
                return !controller.signal.aborted;
            } catch (error) {
                if (!controller.signal.aborted) {
                    this.entities.error = true;
                    console.error(error);
                }
                return false;
            }
        },

        refresh(debounce) {
            clearTimeout(this.timeout);
            this.abortController?.abort();
            this.page = 1;
            this.entities.loading = true;
            this.entities.loadingMore = false;
            this.entities.error = false;
            this.entities.metadata = {};
            this.entities.splice(0);

            this.timeout = setTimeout(async () => {
                const request = this.getDataFromApi();
                const controller = this.abortController;
                await request;
                if (!controller.signal.aborted) {
                    this.entities.loading = false;
                }
            }, debounce);
        },

        async loadMore() {
            if (!this.limit || this.entities.loading || this.entities.loadingMore) {
                return;
            }

            this.page++;
            this.entities.loadingMore = true;
            this.entities.error = false;
            const request = this.getDataFromApi();
            const controller = this.abortController;
            const loaded = await request;
            if (!controller.signal.aborted) {
                if (!loaded) {
                    this.page--;
                }
                this.entities.loadingMore = false;
            }
        },

        showLoadMore() {
            return this.entities.length > 0 && this.entities.metadata?.page < this.entities.metadata?.numPages;
        },

        showEmptyText(type) {
            switch(type) {
                case 'agent':
                    return this.text('Nenhum agente encontrado');
                case 'project':
                    return this.text('Nenhum projeto encontrado');
                case 'opportunity': 
                    return this.text('Nenhuma oportunidade encontrada');
                case 'event':
                    return this.text('Nenhum evento encontrado');
                case 'space':
                    return this.text('Nenhum espaço encontrado');
                default:
                    return this.text('Nenhuma entidade encontrada');
            }
        },
    },
});
