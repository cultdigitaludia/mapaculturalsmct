app.component('search-filter', {
    template: $TEMPLATES['search-filter'],

    setup() {
        // os textos estão localizados no arquivo texts.php deste componente 
        const text = Utils.getTexts('search-filter')
        return { text }
    },
    
    inject: { hasListKeyword: { default: false } },

    props: {
        position: {
            type: String,
            default: 'list'
        },
        pseudoQuery: {
            type: Object,
            required: true
        },
    },

    data() {
        
        return {
            showMenu: false,
        }
    },

    mounted() {
        this.mobileQuery = window.matchMedia('(max-width: 56.25rem)');
        this.mobileQuery.addEventListener('change', this.syncFilterLayout);
        window.addEventListener('mc-pin-click', this.closeFilter);
        window.addEventListener('keydown', this.handleEscape);
        this.syncFilterLayout();
    },

    unmounted() {
        this.mobileQuery?.removeEventListener('change', this.syncFilterLayout);
        window.removeEventListener('mc-pin-click', this.closeFilter);
        window.removeEventListener('keydown', this.handleEscape);
    },

    methods: {
        syncFilterLayout() {
            this.showMenu = this.position === 'list' && !this.mobileQuery.matches;
        },

        handleEscape(event) {
            if (event.key === 'Escape' && !event.defaultPrevented && this.showMenu &&
                (this.position === 'map' || this.mobileQuery.matches)) {
                this.dismissFilter();
            }
        },

        closeOnMobile() {
            if (this.mobileQuery.matches) {
                this.dismissFilter();
            }
        },

        closeFilter() {
            this.showMenu = false;
            document.getElementById('main-header')?.removeAttribute('style');
        },

        dismissFilter() {
            this.closeFilter();
            this.$nextTick(() => this.$refs.toggleButton?.focus({ preventScroll: true }));
        },

        toggleFilter() {
            if (this.showMenu) {
                this.dismissFilter();
                return;
            }

            this.showMenu = true;
            document.getElementById('main-header')?.removeAttribute('style');
            window.dispatchEvent(new CustomEvent('mc-map-filter-open'));
            this.$nextTick(() => this.$refs.closeButton?.focus({ preventScroll: true }));
        },
    },
});
