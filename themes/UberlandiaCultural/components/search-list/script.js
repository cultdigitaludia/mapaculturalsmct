app.component('search-list', {
    template: $TEMPLATES['search-list'],

    provide: { hasListKeyword: true },

    setup() {
        // os textos estão localizados no arquivo texts.php deste componente 
        const text = Utils.getTexts('search-list');

        return { text }
    },

    data() {
        return {
            typeText: '',
            selectedOrder: 'createTimestamp DESC',
        }
    },

    created() {
        if (this.type == "agent") {
            this.typeText = __('text', 'search-list');
        }else {
            this.typeText = __('label', 'search-list');
        }
    },

    props: {
        type: {
            type: String,
            required: true,
        },
        limit: {
            type: Number,
            default: 20,
        },
        select: {
            type: String,
            required: true
        },
        pseudoQuery: {
            type: Object,
            required: true
        }
    },

    computed: {
        query() {
            return Utils.parseListingSearchQuery(this.pseudoQuery);
        },

        order() {
            return this.selectedOrder;
        },
    },
});
