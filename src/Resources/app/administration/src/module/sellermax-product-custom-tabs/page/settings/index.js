import template from './settings.html.twig';
import './settings.scss';

Shopware.Component.register('sellermax-product-custom-tabs-settings', {
    template,

    mixins: [Shopware.Mixin.getByName('notification')],

    data() {
        return {
            isLoading: false,
            isSaving: false,
            fields: [],
            enabledNames: [],
            documentDownloadNames: [],
            hideEmptyTabs: true,
            tabMeasurementsEnabled: false,
            tabPropertiesEnabled: false,
            reviewsEnabled: false,
            displayMode: 'tabs',
            anchorLayout: [],
            draggedLayoutKey: null,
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

        displayModeOptions() {
            return [
                { value: 'tabs', label: this.$tc('sellermax-product-custom-tabs.settings.displayModeTabs') },
                { value: 'anchors', label: this.$tc('sellermax-product-custom-tabs.settings.displayModeAnchors') },
            ];
        },

        layoutItems() {
            const items = [
                { key: 'description', label: this.$tc('sellermax-product-custom-tabs.settings.layoutDescription') },
            ];
            if (this.reviewsEnabled) {
                items.push({ key: 'reviews', label: this.$tc('sellermax-product-custom-tabs.settings.layoutReviews') });
            }
            if (this.tabMeasurementsEnabled) {
                items.push({ key: 'system:measurements', label: this.$tc('sellermax-product-custom-tabs.settings.layoutMeasurements') });
            }
            if (this.displayMode === 'anchors' || this.tabPropertiesEnabled) {
                items.push({ key: 'system:properties', label: this.$tc('sellermax-product-custom-tabs.settings.layoutProperties') });
            }
            this.enabledNames.forEach((name) => {
                items.push({ key: `custom:${name}`, label: this.labelForFieldName(name) });
            });

            return items;
        },

        assignedLayoutKeys() {
            return new Set(this.anchorLayout.flatMap((row) => row.columns).filter(Boolean));
        },

        unassignedLayoutItems() {
            return this.layoutItems.filter((item) => !this.assignedLayoutKeys.has(item.key));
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
                this.documentDownloadNames = Array.isArray(d.documentDownloadFieldNames)
                    ? d.documentDownloadFieldNames.filter((name) => this.enabledNames.includes(name))
                    : [];
                this.hideEmptyTabs = !!d.hideEmptyTabs;
                this.tabMeasurementsEnabled = !!d.tabMeasurementsEnabled;
                this.tabPropertiesEnabled = !!d.tabPropertiesEnabled;
                this.reviewsEnabled = !!d.reviewsEnabled;
                this.displayMode = typeof d.displayMode === 'string' ? d.displayMode : 'tabs';
                this.anchorLayout = this.normalizeAnchorLayout(d.anchorLayout);
                this.reviewsLayout = typeof d.reviewsLayout === 'string' ? d.reviewsLayout : 'default';
                this.measurementsPropertiesOrder =
                    typeof d.measurementsPropertiesOrder === 'string' ? d.measurementsPropertiesOrder : 'measurements_first';
            } catch {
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

        isDocumentDownload(name) {
            return this.documentDownloadNames.includes(name);
        },

        labelForFieldName(name) {
            const f = this.fields.find((x) => x.name === name);

            return f ? f.label : name;
        },

        normalizeAnchorLayout(layout) {
            if (!Array.isArray(layout)) {
                return [];
            }

            return layout
                .slice(0, 20)
                .filter((row) => row && Array.isArray(row.columns) && row.columns.length > 0)
                .map((row) => ({ columns: row.columns.slice(0, 3).map((key) => (typeof key === 'string' ? key : null)) }));
        },

        layoutItemLabel(key) {
            const item = this.layoutItems.find((candidate) => candidate.key === key);

            return item?.label ?? (key === 'reviews' ? this.$tc('sellermax-product-custom-tabs.settings.layoutReviews') : key);
        },

        addLayoutRow(columnCount) {
            this.anchorLayout.push({ columns: Array(columnCount).fill(null) });
        },

        removeLayoutRow(index) {
            this.anchorLayout.splice(index, 1);
        },

        moveLayoutRow(index, direction) {
            const target = index + direction;
            if (target < 0 || target >= this.anchorLayout.length) {
                return;
            }
            const next = [...this.anchorLayout];
            [next[index], next[target]] = [next[target], next[index]];
            this.anchorLayout = next;
        },

        startLayoutDrag(key, event) {
            this.draggedLayoutKey = key;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', key);
        },

        dropLayoutItem(rowIndex, columnIndex, event) {
            const key = this.draggedLayoutKey || event.dataTransfer.getData('text/plain');
            if (!key || !this.layoutItems.some((item) => item.key === key)) {
                return;
            }

            this.anchorLayout.forEach((row) => {
                row.columns = row.columns.map((value) => (value === key ? null : value));
            });
            this.anchorLayout[rowIndex].columns.splice(columnIndex, 1, key);
            this.draggedLayoutKey = null;
        },

        clearLayoutCell(rowIndex, columnIndex) {
            this.anchorLayout[rowIndex].columns.splice(columnIndex, 1, null);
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
                this.documentDownloadNames = this.documentDownloadNames.filter((n) => n !== name);
            }
        },

        onDocumentDownloadToggle(name, value) {
            if (!this.enabledNames.includes(name)) {
                return;
            }
            if (value && !this.documentDownloadNames.includes(name)) {
                this.documentDownloadNames.push(name);
            } else if (!value) {
                this.documentDownloadNames = this.documentDownloadNames.filter((n) => n !== name);
            }
        },

        async onSave() {
            this.isSaving = true;
            try {
                const anchorLayout = this.normalizeAnchorLayout(
                    JSON.parse(JSON.stringify(this.anchorLayout)),
                );
                const res = await this.postAction('config', {
                    enabledFieldNames: this.enabledNames,
                    documentDownloadFieldNames: this.documentDownloadNames,
                    hideEmptyTabs: this.hideEmptyTabs,
                    tabMeasurementsEnabled: this.tabMeasurementsEnabled,
                    tabPropertiesEnabled: this.tabPropertiesEnabled,
                    displayMode: this.displayMode,
                    anchorLayout,
                    reviewsLayout: this.reviewsLayout,
                    measurementsPropertiesOrder: this.measurementsPropertiesOrder,
                });
                const savedLayout = this.normalizeAnchorLayout(res?.data?.anchorLayout);
                if (
                    this.displayMode === 'anchors'
                    && anchorLayout.length > 0
                    && JSON.stringify(savedLayout) !== JSON.stringify(anchorLayout)
                ) {
                    throw new Error(this.$tc('sellermax-product-custom-tabs.settings.layoutSaveMismatch'));
                }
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
