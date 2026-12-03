// As listagens públicas usam os mesmos termos no mapa e na lista.
Utils.parseListingSearchQuery = function (pseudoQuery, nameField = 'name') {
    const { '@keyword': keyword, ...filters } = pseudoQuery;
    const query = Utils.parsePseudoQuery(filters);
    const words = [...new Set((keyword || '').match(/[\p{L}\p{M}\p{N}]+/gu) || [])];
    if (words.length) {
        const conditions = words.map(word => `ILIKE(%${word}%)`);
        if (query[nameField]) {
            conditions.unshift(query[nameField]);
        }
        query[nameField] = conditions.length === 1 ? conditions[0] : `AND(${conditions.join(',')})`;
    }
    return query;
};

app.component('search-keyword', {
    template: $TEMPLATES['search-keyword'],
    emits: ['submitted'],

    props: {
        pseudoQuery: { type: Object, required: true },
        searchLabel: String,
    },

    data() {
        return { keywordDraft: this.pseudoQuery['@keyword'] || '' };
    },

    watch: {
        'pseudoQuery.@keyword'(keyword) {
            this.keywordDraft = keyword || '';
        },
    },

    methods: {
        submitSearch() {
            this.applyKeyword();
            this.$emit('submitted');
        },

        applyKeyword() {
            const keyword = this.keywordDraft.trim().replace(/\s+/g, ' ');
            this.keywordDraft = keyword;
            if (keyword) {
                this.pseudoQuery['@keyword'] = keyword;
            } else {
                delete this.pseudoQuery['@keyword'];
            }
        },

        clearSearch() {
            this.keywordDraft = '';
            this.applyKeyword();
            this.$refs.keyword.focus();
        },
    },
});
