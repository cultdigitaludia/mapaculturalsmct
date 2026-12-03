app.component('search-list-event', {
    template: $TEMPLATES['search-list-event'],

    provide: { hasListKeyword: true },
    
    created() {
        this.eventApi = new API('event');
        this.spaceApi = new API('space');
        this.fetchOccurrences();
    },

    data() {
        return {
            occurrences: [],
            eventTotal: null,
            loading: false,
            page: 1,
            failed: false
        }
    },

    beforeUnmount() {
        clearTimeout(this.refreshTimeout);
        this.requestController?.abort();
        this.totalController?.abort();
    },

    watch: {
        pseudoQuery: {
            handler(){
                clearTimeout(this.refreshTimeout);
                this.requestController?.abort();
                this.totalController?.abort();
                this.eventTotal = null;
                this.loading = true;
                this.page = 1;

                this.refreshTimeout = setTimeout(() => {
                    this.fetchOccurrences();
                }, 500)
            },
            deep: true,
        }
    },

    props: {
        limit: {
            type: Number,
            default: 20,
        },
        select: {
            type: String,
            default: 'id,name,subTitle,files.avatar,seals,terms,classificacaoEtaria,singleUrl'
        },
        spaceSelect: {
            type: String,
            default: 'id,name,endereco,files.avatar,singleUrl'
        },
        pseudoQuery: {
            type: Object,
            required: true
        }
    },

    methods: {
        async fetchOccurrences(page = 1) {
            const query = Utils.parseListingSearchQuery(this.pseudoQuery, 'event:name');
            query['event:@select'] = this.select;
            query['space:@select'] = this.spaceSelect;
            query['@limit'] = this.limit;
            query['@page'] = page;

            const controller = new AbortController();
            this.requestController?.abort();
            this.requestController = controller;
            this.loading = true;
            this.failed = false;
            try {
                const results = await this.eventApi.fetch('occurrences', query, {
                    raw: true,
                    rawProcessor: data => Utils.occurrenceRawProcessor(data, this.eventApi, this.spaceApi),
                    signal: controller.signal,
                });
                if (!controller.signal.aborted) {
                    this.occurrences = page === 1 ? results : this.occurrences.concat(results);
                    this.occurrences.metadata = results.metadata;
                    this.page = page;
                    if (page === 1) {
                        if (results.metadata.count <= results.length) {
                            this.eventTotal = new Set(results.map(({event}) => event.id)).size;
                        } else {
                            this.loadEventTotal(query);
                        }
                    }
                }
            } catch (error) {
                if (!controller.signal.aborted) {
                    if (page === 1) {
                        this.occurrences = [];
                    }
                    this.failed = true;
                    console.error(error);
                }
            } finally {
                if (!controller.signal.aborted) {
                    this.loading = false;
                }
            }
        },

        async loadEventTotal(query) {
            const { '@limit': limit, '@page': page, ...filters } = query;
            const controller = new AbortController();
            this.totalController?.abort();
            this.totalController = controller;
            try {
                const occurrences = await this.eventApi.fetch('occurrences', {
                    ...filters,
                    'event:@select': 'id',
                    'space:@select': 'id',
                }, {
                    raw: true,
                    rawProcessor: ({ event }) => event.id,
                    signal: controller.signal,
                });
                if (!controller.signal.aborted) {
                    this.eventTotal = new Set(occurrences).size;
                }
            } catch (error) {
                if (!controller.signal.aborted) {
                    console.error(error);
                }
            }
        },

        loadMore() {
            if (!this.loading) {
                this.fetchOccurrences(this.page + 1);
            }
        },

        newDate(occurrence, index) {
            return occurrence.starts.date('sql') !== this.occurrences[index - 1]?.starts.date('sql');
        },
    },
});
