import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';
import './page/settings';

Shopware.Module.register('sellermax-product-custom-tabs', {
    type: 'plugin',
    name: 'sellermax-product-custom-tabs',
    title: 'sellermax-product-custom-tabs.general.title',
    description: 'sellermax-product-custom-tabs.general.description',
    version: '1.0.0',
    color: '#189eff',
    icon: 'regular-content',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        index: {
            component: 'sellermax-product-custom-tabs-settings',
            path: 'index',
            meta: {
                parentPath: 'sw.settings.index.shop',
            },
        },
    },

    settingsItem: [
        {
            group: 'shop',
            name: 'sellermax-product-custom-tabs',
            to: 'sellermax.product.custom.tabs.index',
            icon: 'regular-content',
            label: 'sellermax-product-custom-tabs.general.menu',
            privilege: 'system.system_config',
        },
    ],
});
