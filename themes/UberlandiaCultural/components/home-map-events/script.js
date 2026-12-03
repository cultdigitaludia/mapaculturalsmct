app.component('home-map-events', {
    template: $TEMPLATES['home-map-events'],

    props: {
        spaceId: { type: String, required: true },
        period: { type: Object, required: true },
    },

    data() {
        return {
            occurrences: [],
            loading: true,
            failed: false,
        };
    },

    async created() {
        try {
            this.occurrences = await new API('event').fetch('occurrences', {
                ...this.period,
                'space:id': `EQ(${this.spaceId})`,
                '@limit': 3,
                'event:@select': 'id,name,singleUrl',
            }, {
                raw: true,
                rawProcessor: occurrence => ({
                    ...occurrence,
                    startsAt: occurrence.starts.date.slice(0, 19).replace(' ', 'T'),
                }),
            });
        } catch (error) {
            this.failed = true;
            console.error(error);
        } finally {
            this.loading = false;
        }
    },

    computed: {
        spaceEventsUrl() {
            const url = Utils.createUrl('space', 'single', [this.spaceId]);
            url.hash = 'eventos';
            return url.href;
        },
    },

    methods: {
        formatStart(startsAt) {
            const starts = new McDate(startsAt);
            return `${starts.date('2-digit')} · ${starts.time()}`;
        },
    },
});
