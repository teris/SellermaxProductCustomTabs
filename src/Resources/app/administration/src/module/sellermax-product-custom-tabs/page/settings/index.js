import template from './settings.html.twig';

Shopware.Component.register('sellermax-product-custom-tabs-settings', {
    template,

    mixins: [Shopware.Mixin.getByName('notification')],

    data() {
        return {
            isLoading: false,
            isSaving: false,
            fields: [],
            enabledNames: [],
            hideEmptyTabs: true,
            tabMeasurementsEnabled: false,
            tabPropertiesEnabled: false,
            reviewsLayout: 'default',
            measurementsPropertiesOrder: 'measurements_first',
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(),
        };
    },

    computed: {
        enabledSet() {
            const s = new Set(this.enabledNames);

            return s;
        },

        reviewsLayoutOptions() {
            return [
                { value: 'default', label: this.$tc('sellermax-product-custom-tabs.settings.reviewsLayoutDefault') },
                { value: 'reviews_first', label: this.$tc('sellermax-product-custom-tabs.settings.reviewsLayoutReviewsFirst') },
                {
                    value: 'reviews_after_custom_fields',
                    label: this.$tc('sellermax-product-custom-tabs.settings.reviewsLayoutAfterCf'),
                },
                {
                    value: 'reviews_below_description',
                    label: this.$tc('sellermax-product-custom-tabs.settings.reviewsLayoutBelow'),
                },
            ];
        },

        measurementsPropertiesOrderOptions() {
            return [
                { value: 'measurements_first', label: this.$tc('sellermax-product-custom-tabs.settings.mpOrderMeasurementsFirst') },
                { value: 'properties_first', label: this.$tc('sellermax-product-custom-tabs.settings.mpOrderPropertiesFirst') },
            ];
        },
    },

    created() {
        this.loadData();
    },

    methods: {
        postAction(action, data = {}) {
            const client = Shopware.Application.getContainer('init').httpClient;
            return client.post(`_action/sellermax-product-custom-tabs/${action}`, data, {
                headers: { 'Content-Type': 'application/json' },
            });
        },

        getAction(action) {
            const client = Shopware.Application.getContainer('init').httpClient;
            return client.get(`_action/sellermax-product-custom-tabs/${action}`);
        },

        async loadData() {
            this.isLoading = true;
            try {
                const res = await this.getAction('product-fields');
                const d = res.data;
                this.fields = Array.isArray(d.fields) ? d.fields : [];
                this.enabledNames = Array.isArray(d.enabledFieldNames) ? [...d.enabledFieldNames] : [];
                this.hideEmptyTabs = !!d.hideEmptyTabs;
                this.tabMeasurementsEnabled = !!d.tabMeasurementsEnabled;
                this.tabPropertiesEnabled = !!d.tabPropertiesEnabled;
                this.reviewsLayout = typeof d.reviewsLayout === 'string' ? d.reviewsLayout : 'default';
                this.measurementsPropertiesOrder =
                    typeof d.measurementsPropertiesOrder === 'string' ? d.measurementsPropertiesOrder : 'measurements_first';
            } catch (e) {
                this.createNotificationError({
                    message: this.$tc('sellermax-product-custom-tabs.settings.loadError'),
                });
            } finally {
                this.isLoading = false;
            }
        },

        isActive(name) {
            return this.enabledSet.has(name);
        },

        labelForFieldName(name) {
            const f = this.fields.find((x) => x.name === name);

            return f ? f.label : name;
        },

        moveEnabledUp(index) {
            if (index <= 0) {
                return;
            }
            const next = [...this.enabledNames];
            [next[index - 1], next[index]] = [next[index], next[index - 1]];
            this.enabledNames = next;
        },

        moveEnabledDown(index) {
            if (index < 0 || index >= this.enabledNames.length - 1) {
                return;
            }
            const next = [...this.enabledNames];
            [next[index + 1], next[index]] = [next[index], next[index + 1]];
            this.enabledNames = next;
        },

        onToggle(name, value) {
            if (value) {
                if (!this.enabledNames.includes(name)) {
                    this.enabledNames.push(name);
                }
            } else {
                this.enabledNames = this.enabledNames.filter((n) => n !== name);
            }
        },

        async onSave() {
            this.isSaving = true;
            try {
                await this.postAction('config', {
                    enabledFieldNames: this.enabledNames,
                    hideEmptyTabs: this.hideEmptyTabs,
                    tabMeasurementsEnabled: this.tabMeasurementsEnabled,
                    tabPropertiesEnabled: this.tabPropertiesEnabled,
                    reviewsLayout: this.reviewsLayout,
                    measurementsPropertiesOrder: this.measurementsPropertiesOrder,
                });
                this.createNotificationSuccess({
                    message: this.$tc('sellermax-product-custom-tabs.settings.saveSuccess'),
                });
                await this.loadData();
            } catch (e) {
                const msg = e?.response?.data?.message || e.message;
                this.createNotificationError({
                    message: msg || this.$tc('sellermax-product-custom-tabs.settings.saveError'),
                });
            } finally {
                this.isSaving = false;
            }
        },
    },
});
