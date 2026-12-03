app.component('home-numbers', {
    template: $TEMPLATES['home-numbers'],

    data() {
        return {
            monthlyEvents: null,
            totals: { event: null, agent: null, space: null },
        };
    },

    created() {
        this.loadMonthlyEvents().catch(console.error);
        for (const type of Object.keys(this.totals)) {
            this.loadTotal(type).catch(console.error);
        }
    },

    methods: {
        async loadMonthlyEvents() {
            const today = new Date();
            const year = today.getFullYear();
            const month = today.getMonth();
            const occurrences = await new API('event').fetch('occurrences', {
                '@from': new McDate(new Date(year, month, 1)).date('sql'),
                '@to': new McDate(new Date(year, month + 1, 0)).date('sql'),
                '@select': 'id',
                'space:@select': 'id',
                'event:@select': 'id',
            }, { raw: true, rawProcessor: occurrence => occurrence });
            this.monthlyEvents = new Set(occurrences.map(({ event }) => event.id)).size;
        },

        async loadTotal(type) {
            this.totals[type] = await this.count(type);
        },

        async count(type, filter = {}) {
            const api = new API(type);
            const response = await api.GET(api.createApiUrl('find', {
                '@count': 1,
                status: 'EQ(1)',
                ...filter,
            }), {}, { cache: 'no-store' });
            if (!response.ok) {
                throw new Error(`Falha ao consultar o total de ${type}: ${response.status}`);
            }
            return await response.json();
        },

        formatNumber(value, showPlus = true) {
            return value == null ? '—' : `${showPlus ? "+" : ""}${value.toLocaleString('pt-BR')}`;
        },
    },
});
